#!/usr/bin/env node
/**
 * `npm audit` with a time-boxed allowlist — the frontend half of `task audit`,
 * which CI runs on every push and pull request.
 *
 * Usage: node scripts/npm-audit.mjs
 */

import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const allowlist = JSON.parse(
    readFileSync(new URL('./npm-audit-allowlist.json', import.meta.url), 'utf8'),
);
const today = new Date().toISOString().slice(0, 10);

function audit(extraArgs) {
    const run = spawnSync('npm', ['audit', '--json', ...extraArgs], {
        encoding: 'utf8',
        maxBuffer: 64 * 1024 * 1024,
    });

    let report;

    try {
        report = JSON.parse(run.stdout);
    } catch {
        console.error('npm audit did not return JSON:\n', run.stdout, run.stderr);
        process.exit(1);
    }

    if (report.error) {
        console.error('npm audit failed:', report.error.summary ?? report.error);
        process.exit(1);
    }

    const advisories = new Map();

    for (const vulnerability of Object.values(report.vulnerabilities ?? {})) {
        for (const via of vulnerability.via) {
            if (typeof via === 'object') {
                advisories.set(via.url, via);
            }
        }
    }

    return advisories;
}

const advisories = audit([]);
const productionAdvisories = allowlist.some((entry) => entry.scope === 'dev')
    ? audit(['--omit=dev'])
    : new Map();

const failures = [];

for (const [url, advisory] of advisories) {
    const entry = allowlist.find((item) => item.advisory === url);
    const label = `${advisory.severity} ${advisory.name} ${advisory.range}: ${advisory.title} (${url})`;

    if (entry === undefined) {
        failures.push(label);
    } else if (entry.expires < today) {
        failures.push(`${label} — allowlist entry expired on ${entry.expires}`);
    } else if (entry.scope === 'dev' && productionAdvisories.has(url)) {
        failures.push(
            `${label} — allowed for dev dependencies only, but now reaches production dependencies`,
        );
    } else {
        console.log(`allowed until ${entry.expires}: ${label}`);
    }
}

for (const entry of allowlist) {
    if (!advisories.has(entry.advisory)) {
        console.warn(
            `no longer reported, remove from scripts/npm-audit-allowlist.json: ${entry.advisory}`,
        );
    }
}

if (failures.length > 0) {
    console.error(`\n${failures.length} npm audit advisories are not allowed:`);
    failures.forEach((failure) => console.error(`  - ${failure}`));
    process.exit(1);
}

console.log(`npm audit: no unaccepted advisories (${advisories.size} reported).`);
