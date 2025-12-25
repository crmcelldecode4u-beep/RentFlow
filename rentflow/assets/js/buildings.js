/**
 * RentFlow - Buildings Module JavaScript
 * Client-side functionality for buildings management
 * @version 2.0
 */

// Export to CSV functionality
function exportToCSV() {
    const table = document.querySelector('.buildings-grid');
    if (!table) {
        alert('No buildings to export');
        return;
    }
    
    // Get all building cards
    const cards = document.querySelectorAll('.building-card');
    let csv = 'Building Name,Address,City,State,Pincode,Status,Total Units,Occupied,Vacant,Occupancy%\n';
    
    cards.forEach(card => {
        const name = card.querySelector('.building-name').textContent.trim();
        const address = card.querySelector('.building-address').textContent.trim().replace(/,/g, ' -');
        const status = card.querySelector('.status-badge').textContent.trim();
        const stats = card.querySelectorAll('.stat-item span');
        const totalUnits = stats[0] ? stats[0].textContent.replace(' Units', '').trim() : '0';
        const occupied = stats[1] ? stats[1].textContent.replace(' Occupied', '').trim() : '0';
        const vacant = stats[2] ? stats[2].textContent.replace(' Vacant', '').trim() : '0';
        const occupancy = card.querySelector('.occupancy-text').textContent.replace('% Occupied', '').trim();
        
        // Extract address components (simplified)
        const addressParts = address.split('-');
        const street = addressParts[0] || '';
        const city = addressParts[1] || '';
        const state = addressParts[2] || '';
        const pincode = addressParts[3] || '';
        
        csv += `"${name}","${street}","${city}","${state}","${pincode}","${status}",${totalUnits},${occupied},${vacant},${occupancy}\n`;
    });
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `buildings_export_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.building-form');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const pincode = document.getElementById('pincode').value;
            const phone = document.getElementById('contact_phone').value;
            
            // Validate pincode
            if (pincode && !/^\d{6}$/.test(pincode)) {
                e.preventDefault();
                alert('Please enter a valid 6-digit pincode');
                document.getElementById('pincode').focus();
                return false;
            }
            
            // Validate phone
            if (phone && !/^\d{10}$/.test(phone)) {
                e.preventDefault();
                alert('Please enter a valid 10-digit phone number');
                document.getElementById('contact_phone').focus();
                return false;
            }
        });
    }
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});

// Smooth scroll to form when clicking "Add Building"
function scrollToForm() {
    document.getElementById('addBuildingForm').scrollIntoView({ 
        behavior: 'smooth',
        block: 'start'
    });
}
