// ============================================================
//  EXPORT.JS — Export Tabel ke CSV
// ============================================================

function exportCSV(containerId, filename) {
    const tbl = document.querySelector('#' + containerId + ' table');
    if (!tbl) return;
    let csv = '';
    tbl.querySelectorAll('tr').forEach(row => {
        const cols = [...row.querySelectorAll('th, td')]
            .map(c => '"' + c.innerText.replace(/"/g, '""') + '"');
        csv += cols.join(',') + '\n';
    });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href     = URL.createObjectURL(blob);
    link.download = filename + '_' + new Date().toISOString().slice(0, 10) + '.csv';
    link.click();
}