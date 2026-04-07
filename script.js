// Modal and UI Styles
const styles = `
/* Modal styling */
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.4);
}

.modal-content {
    position: relative;
    background-color: #fff;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    max-height: 80vh;
    overflow-y: auto;
    width: 80%;
    max-width: 900px;
}

.close {
    position: absolute;
    right: 15px;
    top: 10px;
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover,
.close:focus {
    color: #000;
    text-decoration: none;
}

.detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.detail-section {
    margin-bottom: 20px;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 10px;
}

.detail-item {
    margin-bottom: 10px;
}

.detail-item label {
    display: block;
    font-weight: bold;
    color: #666;
    font-size: 0.9em;
    margin-bottom: 3px;
}

.reason-box {
    background-color: #f9f9f9;
    border: 1px solid #eee;
    border-radius: 4px;
    padding: 15px;
    white-space: pre-wrap;
    max-height: 150px;
    overflow-y: auto;
    margin-bottom: 15px;
    line-height: 1.5;
    word-break: break-word;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .modal-content {
        width: 95%;
        margin: 2% auto;
        max-height: 90vh;
        padding: 15px;
    }
    
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .application-detail {
        max-height: none;
        overflow-y: visible;
    }
    
    .reason-box {
        max-height: 120px;
    }
}
`;

// Add styles to document
const styleSheet = document.createElement('style');
styleSheet.textContent = styles;
document.head.appendChild(styleSheet);

// 通知系统
function showNotification(message, type = 'info') {
    const container = document.getElementById('notification-container') || createNotificationContainer();
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    container.appendChild(notification);
    setTimeout(() => notification.remove(), 3000);
}

function createNotificationContainer() {
    const container = document.createElement('div');
    container.id = 'notification-container';
    container.className = 'notification-container';
    document.body.appendChild(container);
    return container;
}

// 加载动画 （loadiing的圈圈）
function showLoading() {
    const loader = document.createElement('div');
    loader.className = 'loader';
    loader.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(loader);
}

function hideLoading() {
    document.querySelector('.loader')?.remove();
}

// 验证表格 （在apply leave的时候能用到）
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', function(e) {
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('error');
                showNotification(`${field.name} is required`, 'error');
            } else {
                field.classList.remove('error');
            }
        });

        if (!isValid) e.preventDefault();
    });
}

// 表格排序 （能用在manager check all application的时候排序）
function makeTableSortable(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const headers = table.querySelectorAll('th');
    headers.forEach((header, index) => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', () => {
            sortTable(table, index);
        });
    });
}

function sortTable(table, column) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const isNumeric = !isNaN(rows[0].children[column].textContent);
    const isDate = !isNaN(Date.parse(rows[0].children[column].textContent));

    rows.sort((a, b) => {
        let aValue = a.children[column].textContent.trim();
        let bValue = b.children[column].textContent.trim();

        if (isNumeric) {
            return parseFloat(aValue) - parseFloat(bValue);
        } else if (isDate) {
            return new Date(aValue) - new Date(bValue);
        } else {
            return aValue.localeCompare(bValue);
        }
    });

    if (table.dataset.sortColumn === column.toString()) {
        rows.reverse();
        table.dataset.sortDirection = table.dataset.sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
        table.dataset.sortColumn = column;
        table.dataset.sortDirection = 'asc';
    }

    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));
}

// 搜索功能 （在manager check all application时通过Staff的名字搜索）
function addSearchFunctionality(searchId, tableId) {
    const searchInput = document.getElementById(searchId);
    const table = document.getElementById(tableId);
    if (!searchInput || !table) return;

    searchInput.addEventListener('input', function() {
        const searchText = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchText) ? '' : 'none';
        });
    });
}

// 模态框 （可以用在manager check all application的时候显示leave的detail）
function initModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    const closeBtn = modal.querySelector('.close');
    if (closeBtn) {
        closeBtn.onclick = () => modal.style.display = 'none';
    }

    window.onclick = (event) => {
        if (event.target === modal) modal.style.display = 'none';
    };
}

function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'block';
}

// 日期验证 （在apply leave的时候能用到）
function validateDates(startDateId, endDateId) {
    const startDate = document.getElementById(startDateId);
    const endDate = document.getElementById(endDateId);
    if (!startDate || !endDate) return;

    startDate.addEventListener('change', () => {
        endDate.min = startDate.value;
        if (endDate.value && endDate.value < startDate.value) {
            endDate.value = startDate.value;
            showNotification('End date adjusted to match start date', 'info');
        }
    });
}

// 导航菜单
function initNavigationMenu() {
    const menu = document.querySelector('.menu');
    const navLinks = document.querySelector('.nav-links');
    
    if (menu && navLinks) {
        menu.addEventListener('click', function() {
            menu.classList.toggle('active');
            navLinks.classList.toggle('active');
        });
    }
}

// User Management Functions
function editUser(userId, name, email, roleId, password) {
    document.getElementById('edit_user_id').value = userId;
    document.getElementById('edit_new_user_id').value = userId;
    document.getElementById('edit_password').value = password || '';
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role_id').value = roleId;
    document.getElementById('editModal').style.display = 'block';
}

// Leave Application Functions
function viewDetails(leaveId, reason, userName) {
    // Show loading indicator
    document.getElementById('applicationDetails').innerHTML = '<p class="text-center">Loading...</p>';
    document.getElementById('detailsModal').style.display = 'block';
    
    // Fetch application details via AJAX
    fetch('get_leave_details.php?leave_id=' + leaveId)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                document.getElementById('applicationDetails').innerHTML = 
                    '<p class="text-center text-danger">Error: ' + data.error + '</p>';
                return;
            }
            
            // Format the details in HTML
            let statusClass = 'status-' + data.status_name.toLowerCase();
            let html = `
                <div class="application-detail">
                    <div class="detail-header">
                        <h4>Application #${data.leave_id}</h4>
                        <span class="status-badge ${statusClass}">${data.status_name}</span>
                    </div>
                    <div class="detail-section">
                        <h5>Employee Information</h5>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Name:</label>
                                <span>${data.user_name}</span>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <span>${data.email}</span>
                            </div>
                        </div>
                    </div>
                    <hr class="modal-divider">
                    <div class="detail-section">
                        <h5>Leave Information</h5>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Type:</label>
                                <span>${data.type_name}</span>
                            </div>
                            <div class="detail-item">
                                <label>Duration:</label>
                                <span>${data.duration_days} day(s)</span>
                            </div>
                            <div class="detail-item">
                                <label>Start Date:</label>
                                <span>${data.formatted_start_date}</span>
                            </div>
                            <div class="detail-item">
                                <label>End Date:</label>
                                <span>${data.formatted_end_date}</span>
                            </div>
                            <div class="detail-item">
                                <label>Submitted:</label>
                                <span>${data.formatted_submission_date}</span>
                            </div>
                        </div>
                    </div>
                    <hr class="modal-divider">
                    <div class="detail-section">
                        <h5>Reason</h5>
                        <div class="reason-box">
                            ${data.reason}
                        </div>
                    </div>
`;
            
            // Approval/rejection buttons removed
            
            html += `</div>`;
            
            document.getElementById('applicationDetails').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('applicationDetails').innerHTML = 
                '<p class="text-center text-danger">Error loading details. Please try again.</p>';
            console.error('Error:', error);
        });
}

// Modal management functions
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Initialize modal close buttons and outside click handlers
function initModalHandlers() {
    // Close modal when clicking on X
    const closeButtons = document.querySelectorAll('.close');
    closeButtons.forEach(button => {
        button.onclick = function() {
            const modal = this.closest('.modal');
            if (modal) modal.style.display = 'none';
        };
    });
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    };
}

// 页面初始化
document.addEventListener('DOMContentLoaded', () => {
    createNotificationContainer();
    initNavigationMenu();
    
    document.querySelectorAll('form').forEach(form => {
        if (form.id) validateForm(form.id);
    });
    
    document.querySelectorAll('table').forEach(table => {
        if (table.id) makeTableSortable(table.id);
    });
    
    // Initialize modals - using both approaches for compatibility
    document.querySelectorAll('.modal').forEach(modal => {
        if (modal.id) initModal(modal.id);
    });
    
    // Initialize modal handlers for user management
    initModalHandlers();
});