async function saveTabularReport(report, filename) {
    const stage = document.createElement('div');
    stage.className = 'tabular-pdf-stage';
    stage.setAttribute('aria-hidden', 'true');
    const copy = report.cloneNode(true);
    copy.removeAttribute('id');
    stage.appendChild(copy);
    document.body.appendChild(stage);

    try {
        await document.fonts?.ready;
        await Promise.all([...copy.querySelectorAll('img')].map(img => img.decode().catch(() => {})));

        const table = copy.querySelector('table');
        const rows = [...table.tBodies].flatMap(body => [...body.rows]);
        rows.push(...(table.tFoot?.rows ?? []));
        const bounds = copy.getBoundingClientRect();
        const width = Math.ceil(bounds.width);
        const headerHeight = Math.floor(rows[0].getBoundingClientRect().top - bounds.top);
        const pdf = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
        const margin = 8;
        const pageWidth = pdf.internal.pageSize.getWidth() - margin * 2;
        const ratio = pageWidth / width;
        const bodyLimit = Math.floor((pdf.internal.pageSize.getHeight() - margin * 2 - 5) / ratio) - headerHeight;
        if (bodyLimit <= 0) throw new Error('Report header exceeds the printable page.');

        const capture = (y, height) => html2canvas(copy, {
            x: 0, y, width, height, scale: 2, windowWidth: width,
            backgroundColor: '#ffffff', useCORS: true, logging: false,
        });
        const header = await capture(0, headerHeight);
        let lastSpannedRow = -1;
        const breaks = rows.map((row, index) => {
            for (const cell of row.cells) {
                lastSpannedRow = Math.max(lastSpannedRow, index + cell.rowSpan - 1);
            }
            return {
                bottom: Math.ceil(row.getBoundingClientRect().bottom - bounds.top),
                betweenInvoices: index >= lastSpannedRow,
            };
        });

        let offset = headerHeight;
        let first = 0;
        let page = 1;
        while (first < breaks.length) {
            let end = first;
            let preferredEnd = -1;
            while (end < breaks.length && breaks[end].bottom - offset <= bodyLimit) {
                if (breaks[end].betweenInvoices) preferredEnd = end;
                end++;
            }
            const last = end === breaks.length ? end - 1 : Math.max(first, preferredEnd >= first ? preferredEnd : end - 1);
            const height = breaks[last].bottom - offset;
            const body = await capture(offset, height);
            if (page > 1) pdf.addPage();
            pdf.addImage(header, 'PNG', margin, margin, pageWidth, headerHeight * ratio, 'report-heading', 'FAST');
            // Scale an exceptionally tall row instead of clipping its contents.
            const scaledWidth = pageWidth * Math.min(1, bodyLimit / height);
            pdf.addImage(body, 'PNG', margin, margin + headerHeight * ratio,
                scaledWidth, Math.min(height, bodyLimit) * ratio, undefined, 'FAST');
            pdf.setFontSize(8);
            pdf.text(String(page), pdf.internal.pageSize.getWidth() - margin, pdf.internal.pageSize.getHeight() - 4, { align: 'right' });
            first = last + 1;
            offset = breaks[last].bottom;
            page++;
        }

        pdf.save(filename + '.pdf');
    } finally {
        stage.remove();
    }
}

document.addEventListener('click', async event => {
    const button = event.target.closest('button[data-tabular-pdf]');
    if (!button || button.disabled) return;

    const original = button.innerHTML;
    button.disabled = true;
    button.textContent = 'Preparing PDF…';
    try {
        await saveTabularReport(document.getElementById(button.dataset.tabularPdf), button.dataset.pdfFilename);
    } catch (error) {
        console.error('Could not download report PDF', error);
        alert('Could not download the report PDF. Please try again.');
    } finally {
        button.innerHTML = original;
        button.disabled = false;
    }
});
