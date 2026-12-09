/**
 * Excel Export Functionality
 * Requires: ExcelJS and FileSaver.js
 */

function initExcelExport(buttonId, hasActions) {
    const exportBtn = document.getElementById(buttonId);
    if (!exportBtn) return;
    
    exportBtn.addEventListener('click', async function() {
        const table = document.querySelector('.table-responsive table');
        if (!table) {
            showAlert('No data to export', 'error');
            return;
        }
        
        const exportName = this.value || 'Export';
        const workbook = new ExcelJS.Workbook();
        const worksheet = workbook.addWorksheet('Data');
        
        // Get headers (exclude Actions column if present)
        const headers = [];
        const headerCells = table.querySelectorAll('thead th');
        const colCount = hasActions ? headerCells.length - 1 : headerCells.length;
        
        headerCells.forEach((th, index) => {
            if (index < colCount) {
                headers.push(th.textContent.trim());
            }
        });
        
        // Add header row with styling
        const headerRow = worksheet.addRow(headers);
        headerRow.eachCell((cell, colNumber) => {
            cell.fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: { argb: '4CAF50' } // Green to match theme
            };
            cell.font = {
                bold: true,
                color: { argb: 'FFFFFF' }
            };
            cell.alignment = { vertical: 'middle', horizontal: 'center' };
            cell.border = {
                top: { style: 'thin', color: { argb: '000000' } },
                left: { style: 'thin', color: { argb: '000000' } },
                bottom: { style: 'thin', color: { argb: '000000' } },
                right: { style: 'thin', color: { argb: '000000' } }
            };
        });
        
        // Get and add data rows
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const rowData = [];
            const cells = row.querySelectorAll('td');
            cells.forEach((td, index) => {
                if (index < colCount) {
                    rowData.push(td.textContent.trim());
                }
            });
            
            const dataRow = worksheet.addRow(rowData);
            dataRow.eachCell((cell, colNumber) => {
                cell.border = {
                    top: { style: 'thin', color: { argb: '000000' } },
                    left: { style: 'thin', color: { argb: '000000' } },
                    bottom: { style: 'thin', color: { argb: '000000' } },
                    right: { style: 'thin', color: { argb: '000000' } }
                };
                cell.alignment = { vertical: 'middle', horizontal: 'left' };
            });
        });
        
        // Auto-fit column widths
        worksheet.columns.forEach((column, index) => {
            let maxLength = headers[index] ? headers[index].length : 10;
            column.eachCell({ includeEmpty: true }, (cell) => {
                const cellLength = cell.value ? cell.value.toString().length : 0;
                if (cellLength > maxLength) {
                    maxLength = cellLength;
                }
            });
            column.width = Math.min(maxLength + 2, 50);
        });
        
        // Generate filename with date
        const date = new Date().toISOString().slice(0, 10);
        const filename = exportName + '_' + date + '.xlsx';
        
        // Download file
        const buffer = await workbook.xlsx.writeBuffer();
        const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        saveAs(blob, filename);
    });
}
