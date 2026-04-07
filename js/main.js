// Modal functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('[required]');
    
    for(let input of inputs) {
        if(!input.value.trim()) {
            alert('Please fill in all required fields');
            input.focus();
            return false;
        }
    }
    return true;
}

// Auto-hide success/error messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert-success, .alert-error');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Search functionality
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const filter = input.value.toUpperCase();
    const table = document.getElementById(tableId);
    const tr = table.getElementsByTagName('tr');
    
    for(let i = 1; i < tr.length; i++) {
        let found = false;
        const td = tr[i].getElementsByTagName('td');
        for(let j = 0; j < td.length; j++) {
            if(td[j]) {
                const txtValue = td[j].textContent || td[j].innerText;
                if(txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                }
            }
        }
        tr[i].style.display = found ? '' : 'none';
    }
}

// Export table to CSV
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for(let row of rows) {
        const rowData = [];
        const cols = row.querySelectorAll('td, th');
        for(let col of cols) {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        }
        csv.push(rowData.join(','));
    }
    
    const csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
    const downloadLink = document.createElement('a');
    downloadLink.download = filename + '.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.click();
}

// Confirm delete
function confirmDelete(itemName) {
    return confirm(`Are you sure you want to delete this ${itemName}? This action cannot be undone.`);
}

// Live vote count update
function updateVoteCounts() {
    fetch('process_ballot.php?action=get_vote_counts')
        .then(response => response.json())
        .then(data => {
            for(let candidateId in data) {
                const element = document.getElementById(`votes-${candidateId}`);
                if(element) {
                    element.textContent = data[candidateId];
                }
            }
        });
}

// Refresh data every 30 seconds if on dashboard
if(window.location.pathname.includes('index.php')) {
    setInterval(() => {
        location.reload();
    }, 30000);
}