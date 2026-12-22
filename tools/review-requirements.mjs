import fs from 'node:fs';
const file='docs/REQUIREMENTS_MATRIX.md';const original=fs.readFileSync(file,'utf8').split(/\r?\n/);let count=0;const totals={};
const evidence={1:'browser.mjs; security.mjs; source review',2:'IMPLEMENTATION_PLAN; PROGRESS; TEST_REPORT',3:'DESIGN_REFERENCES; reference screenshots',4:'composer checks; migrations; security.mjs',5:'domain.php; import-pipeline.php; dictionary-audit.json',6:'DATA_AUDIT; credits; export.mjs',7:'domain.php; import-pipeline.php; report-snapshot.json',8:'curriculum-path.php; learning-extended.php',9:'domain.php; race.mjs; learning-extended.php',10:'domain.php; browser.mjs; live callback pending',11:'browser.mjs; learning-extended.php',12:'advanced-ui.mjs; tour screenshot',13:'browser.mjs; security.mjs',14:'browser.mjs; Learning::dashboard review',15:'curriculum-path.php; domain.php; advanced-ui.mjs',16:'advanced-ui.mjs; source review',17:'browser.mjs; learning-extended.php; load.mjs',18:'providers.php; media.ts review; Azure live pending',19:'providers.php; advanced-ui.mjs; physical device pending',20:'providers.php; AI.php/AIStream.php review; live pending',21:'providers.php; domain.php; dry-run .eml',22:'operations-ui.mjs; export.mjs; server policy tests',23:'browser.mjs; axe; screenshots; device checks pending',24:'browser.mjs; screenshots; Lighthouse; MOTION_SPEC',25:'loader source checksum; browser.mjs; build',26:'offline.php; offline-ui.mjs; browser.mjs',27:'load-results; bundle-results; lighthouse-summary',28:'browser.mjs SSR/404; Lighthouse SEO; source review',29:'migrations; domain.php; restore-results',30:'API.md; domain.php; race.mjs; security checks',31:'security.mjs; domain.php; providers.php; restore test',32:'TEST_REPORT; provider/device gaps',33:'TEST_REPORT; screenshots; PERFORMANCE',34:'README; RUNBOOK; deploy configs; restore test',35:'IMPLEMENTATION_PLAN; REMAINING_WORK',36:'PROGRESS; TEST_REPORT; DATA_AUDIT'};
const defaults={
 1:['PARTIAL','Core product built; advanced curriculum and complete acceptance remain open'],
 2:['DOCUMENTED','Workspace inspection, checklist, decisions and ongoing progress recorded'],
 3:['VERIFIED_LOCAL','Four public reference pages inspected; reference observations recorded'],
 4:['VERIFIED_LOCAL','PHP MVC/root front controller, migrations/build/server security exercised locally'],
 5:['VERIFIED_LOCAL','Full pinned source reconciled by counts/raw hashes; isolated pipeline tests'],
 6:['DOCUMENTED','Source licenses/attribution preserved; public credits and licensed export tested'],
 7:['PARTIAL','Every sense ranked; heuristic/reference provenance present; full licensed frequency/AI editorial pipeline acceptance pending'],
 8:['PARTIAL','39 published starter lessons/962 steps/130 senses; full general and specialist path tested; complete CEFR course and independent pedagogical review still pending'],
 9:['VERIFIED_LOCAL','SM-2, immutable events, limits, UTC/DST, replay/stale state and real concurrent review tested'],
 10:['LIVE_BLOCKED','SDK flow/negative callback and local identity behavior tested; positive live Google callback pending'],
 11:['VERIFIED_LOCAL','Seven-step onboarding/resume, placement and preferences exercised locally'],
 12:['PARTIAL','Interactive sandbox/persistence/no-progress tested; full keyboard/screen-reader/device coverage pending'],
 13:['VERIFIED_LOCAL','Public/SPA route, deep link, guards and ownership checks exercised locally'],
 14:['PARTIAL','Daily CTA/activity/budget behavior implemented; exhaustive backlog/day-state UI coverage pending'],
 15:['PARTIAL','962 published steps executed with editorial answers; optional AI writing live and broader editorial bank pending'],
 16:['PARTIAL','Core answer/audio/save/reorder actions work; complete shortcut/haptic/hint/report interaction coverage pending'],
 17:['PARTIAL','Full server dictionary/notebook/search/filters exercised; 13 topics and sense-level audio mapping tools tested; full corpus tagging and live audio review pending'],
 18:['LIVE_BLOCKED','Browser fallback and real Azure adapter/cache available; cloud playback/provider acceptance pending'],
 19:['PARTIAL','MediaRecorder/decoder/upload/cleanup tested with synthetic mic; live assessment and physical devices pending'],
 20:['PARTIAL','Real adapter/SSE/quota/error contract tests; monetary budget/races/per-model capability probes/idempotent paid requests tested; live provider pending'],
 21:['PARTIAL','Outbox/dedupe/unsubscribe/dry-run/suppression tested; seven templates/sender/preview/security/support/retry controls tested; live SMTP delivery/DNS pending'],
 22:['PARTIAL','Visual clone/editor/topic/runtime/AI/mail/audio controls implemented and scoped tests recorded; complete operator and live acceptance pending'],
 23:['PARTIAL','Responsive screenshots/axe tested; complete state catalog and manual WCAG/device acceptance pending'],
 24:['PARTIAL','SSR/shared word four-stage storyboard/reverse scroll/mobile/reduced-motion/no-JS tested; low-end physical phone profiling pending'],
 25:['VERIFIED_LOCAL','Original SVG found/validated; shared delayed reduced-motion loader built and rendered'],
 26:['PARTIAL','Opt-in packs/TTL/20MB/owner purge/exact sync/409 conflict tested in actual offline browser; physical-device/PWA update acceptance pending'],
 27:['VERIFIED_LOCAL','Local load/bundle/Lighthouse results recorded with environment and limits'],
 28:['VERIFIED_LOCAL','Public SSR/404/metadata/sitemap and local Lighthouse SEO checked'],
 29:['VERIFIED_LOCAL','Versioned FKs/uniques/transactions/privacy deletion and isolated restore checked'],
 30:['PARTIAL','Core consistency/auth/idempotency/error paths tested; exhaustive per-field API acceptance pending'],
 31:['PARTIAL','Local security/file blocking/ownership/secrets/restore checks; production TLS/proxy and full audit pending'],
 32:['PARTIAL','Executed automated suites listed in TEST_REPORT; required live/device scenarios still open'],
 33:['PARTIAL','Browser/axe/load/security evidence present; exhaustive manual/device/motion scenarios pending'],
 34:['DOCUMENTED','Reproducible setup/deploy/operations guides provided; no production deployment performed'],
 35:['PARTIAL','Phase checklist distinguishes tested core from incomplete requirements'],
 36:['DOCUMENTED','Source, reports, setup, exact dataset and open dependencies provided']
};
const lines=original.filter(l=>/^\| \d+\.\d+ \|/.test(l)).map(line=>{
 const fields=line.split(' | ');const id=fields[0].slice(2),section=Number(id.split('.')[0]),text=fields[1];let [status,detail]=defaults[section];
 if(/gói.*offline|Offline bundle|answer events.*offline|offline queue/i.test(text)){status='VERIFIED_LOCAL';detail='Explicit pack download, disconnected F5/audio, answer queue, server sync, cross-tab/device conflict, expiry/export and account purge tested; no offline official score';}
 else if(/shared-element|word card chuyển trạng thái|quỹ đạo SVG|chuyển bố cục dọc/i.test(text)){status='PARTIAL';detail='Shared word storyboard, mobile controls, reverse scroll and reduced-motion/no-JS tested; physical-phone motion profiling pending';}
 else if(/tần suất.*spoken|phân biệt spoken|tần suất sử dụng từ một nguồn/i.test(text)){status='NOT_COMPLETE';detail='No licensed spoken/written frequency dataset imported';}
 else if(/minimal pairs|hướng dẫn môi\/lưỡi/i.test(text)){status='NOT_COMPLETE';detail='Four initial articulation/minimal-pair exercises with recording/replay and context handoff tested; independent expert review and complete phonetics course pending';}
 else if(/topic|chủ đề/.test(text)&&[7,17].includes(section)){status='PARTIAL';detail='13 curated topics/130 mapped senses, manual review persistence, exact dictionary filter and sense links tested; full-corpus tagging pending';}
 else if(/iOS keyboard|bàn phím ảo|iPhone thật|điện thoại.*thật|Safari\/iOS/.test(text)){status='DEVICE_UNVERIFIED';detail='Desktop emulation/synthetic mic only; physical phone acceptance not run';}
 else if(section===5&&/Phân biệt headword/.test(text)){status='PARTIAL';detail='Source/POS-driven kind labels retained; not all lexical categories independently verified';}
 else if([7,8].includes(section)&&/stable ID|cefr_level.*nullable|Không.*C2|toàn bộ dữ liệu có trạng thái|Không.*CEFR giả/i.test(text)){status='VERIFIED_LOCAL';detail='Null sense CEFR and full deterministic rank coverage verified in domain/import tests';}
 else if([10,11].includes(section)&&/ghi đè|email liên hệ|onboarding|Support|role|CSRF|hồ sơ tùy chỉnh/i.test(text)){status='VERIFIED_LOCAL';detail='Local identity/profile/permissions/purpose-token behavior tested; live Google separately pending';}
 else if(section===27&&/INP|VPS|điện thoại|animation/i.test(text)){status='PARTIAL';detail='Local lab measurements only; field INP/low-end physical phone/small-VPS capacity not established';}
 else if(section===31&&/backup|restore/i.test(text)){status='VERIFIED_LOCAL';detail='Fresh dump restored in isolated DB; counts matched and DB removed';}
 else if(section===22&&/Curriculum|Dictionary|Users|Roles|Audit|export/i.test(text)){status='PARTIAL';detail='Core API/UI/policy/version/export tested; full advanced editorial operations not all accepted';}
 else if([18,19,20,21].includes(section)&&/không.*bịa|không.*giả|không.*điểm.*transcript|null|không.*sent/i.test(text)){status='VERIFIED_LOCAL';detail='Missing provider/error states honest; contract tests do not claim live success';}
 totals[status]=(totals[status]??0)+1;count++;
 return `| ${id} | ${text} | ${fields[2]} | ${evidence[section]} | ${status}: ${detail} |`;
});
if(count!==433)throw Error('Unexpected requirement count: '+count);
const intro=`# Requirements matrix\n\nAll433 numbered/bulleted requirements retained from the original36 sections. Status is scoped: VERIFIED_LOCAL means the described local check ran, DOCUMENTED means implementation/operations evidence is written, PARTIAL/NOT_COMPLETE remain open, LIVE_BLOCKED/DEVICE_UNVERIFIED have no claimed provider/device pass. A matching file is not proof of full acceptance. See [TEST_REPORT](TEST_REPORT.md) and [REMAINING_WORK](REMAINING_WORK.md).\n\nCounts: ${Object.entries(totals).map(([k,v])=>k+' '+v).join('; ')}. These are not a percentage-complete score; rows can combine several obligations.\n\n| ID | Requirement (original specification) | Module | Verification | Status and scope |\n|---|---|---|---|---|\n`;
fs.writeFileSync(file,intro+lines.join('\n')+'\n');console.log(count,totals);
