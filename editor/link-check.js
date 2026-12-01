// The Broken links panel (More → Broken links): the last report, from lapis.plugin('link-check').
export default function (lapis) {
    const { h, t } = lapis;

    lapis.registerPanel('link-check', {
        label: t('link_check.title'),
        render(body) {
            const report = lapis.plugin('link-check')?.report;

            if (!report) {
                body.append(h('p', { class: 'lp-empty' }, t('link_check.never')));
                return;
            }

            const checked = new Date(report.checked_at).toLocaleString(lapis.locale);
            const summary = t('link_check.summary', { links: report.links, broken: report.broken.length, checked });

            if (report.broken.length === 0) {
                body.append(h('div', { class: 'lp-callout' }, summary), h('p', { class: 'lp-help' }, t('link_check.how')));
                return;
            }

            body.append(h('p', { class: 'lp-help' }, summary));

            for (const link of report.broken) {
                body.append(h('section', { class: 'lp-change-group' },
                    h('h3', { class: 'lp-group-title' }, link.url),
                    h('p', { class: 'lp-field-error' }, link.reason),
                    h('ul', { class: 'lp-usages' }, ...link.places.map((place) => h('li', {}, place.url ? h('a', { href: place.url }, place.label) : place.label))),
                ));
            }

            body.append(h('p', { class: 'lp-help' }, t('link_check.how')));
        },
    });
}
