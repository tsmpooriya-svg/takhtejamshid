/* Replaces the "spaces as columns" paragraphs of one article with the prepared table(s).
   Safe by design: works on the stored (raw) text, finds each range by its first and last paragraph's letters/digits,
   checks the number of non-empty paragraphs and that no photo sits inside, and changes nothing if any check fails.
   Usage in wp-admin: await takhtTables(slug, reps, save) → report. WordPress keeps the previous version as a revision. */
window.takhtTables = async function (slug, reps, save) {
	const norm = (s) => (s || '').replace(/[^\p{L}\p{N}]/gu, '');
	const list = typeof slug === 'number'
		? [await wp.apiFetch({ path: `/wp/v2/posts/${slug}?context=edit&_fields=id,content,modified` })]
		: await wp.apiFetch({ path: `/wp/v2/posts?slug=${encodeURIComponent(decodeURIComponent(slug))}&context=edit&_fields=id,content,modified&status=publish,draft,private` });
	if (list.length !== 1) return { ok: false, why: 'post not found: ' + slug };
	const p = list[0], raw = p.content.raw;
	const doc = new DOMParser().parseFromString('<!doctype html><body>' + raw + '</body>', 'text/html');
	const report = [];
	for (const r of reps) {
		const kids = [...doc.body.children];
		const i = kids.findIndex((k) => norm(k.textContent) === norm(r.first));
		const j = kids.findIndex((k, x) => x >= i && norm(k.textContent) === norm(r.last));
		if (i < 0 || j < 0) return { ok: false, why: `anchor not found (${i}, ${j}): ${r.first.slice(0, 40)}`, id: p.id };
		const range = kids.slice(i, j + 1);
		const n = range.filter((k) => norm(k.textContent)).length;
		if (n !== r.count) return { ok: false, why: `count ${n} ≠ ${r.count}: ${r.first.slice(0, 40)}`, id: p.id };
		if (range.some((k) => k.querySelector('img,iframe,video,table'))) return { ok: false, why: 'media inside range: ' + r.first.slice(0, 40), id: p.id };
		const t = doc.createElement('template'); t.innerHTML = r.html;
		kids[i].before(...t.content.children); // every table of the run (a Persian and an English one can come together)
		range.forEach((k) => k.remove());
		report.push(`${n} paragraphs → table`);
	}
	const next = doc.body.innerHTML;
	if (!save) return { ok: true, id: p.id, report, before: raw.length, after: next.length };
	const res = await wp.apiFetch({ path: `/wp/v2/posts/${p.id}`, method: 'POST', data: { content: next } });
	return { ok: true, saved: true, id: p.id, report, modified: res.modified, link: res.link };
};
