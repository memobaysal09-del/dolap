<?php
require_once 'db.php';

// Get categories with ordering
function getCategoriesOrdered($conn) {
    $result = $conn->query("SELECT * FROM categories ORDER BY order_index ASC, name ASC");
    $categories = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    return $categories;
}

// Update category order
function updateCategoryOrder($conn, $categoryOrders) {
    if (!$categoryOrders || !is_array($categoryOrders)) {
        return ['success' => false, 'error' => 'Invalid category orders'];
    }
    
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("UPDATE categories SET order_index=? WHERE id=?");
        
        foreach ($categoryOrders as $index => $category_id) {
            $order_index = $index + 1; // Start from 1 instead of 0
            $stmt->bind_param("ii", $order_index, $category_id);
            $stmt->execute();
        }
        
        $conn->commit();
        return ['success' => true];
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'update_order':
            if (isset($_POST['category_orders'])) {
                $category_orders = json_decode($_POST['category_orders'], true);
                $result = updateCategoryOrder($conn, $category_orders);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'error' => 'No category orders provided']);
            }
            break;
            
        case 'get_categories':
            $categories = getCategoriesOrdered($conn);
            echo json_encode($categories);
            break;
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Sıralama Yöneticisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .category-item {
            padding: 15px;
            margin-bottom: 8px;
            background-color: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .category-item:hover {
            background-color: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .category-item.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
        }
        
        .category-list.edit-mode .category-item {
            border: 2px dashed #007bff;
            cursor: move;
        }
        
        .category-list.edit-mode .category-item:hover {
            background-color: #e3f2fd;
            border-color: #0056b3;
        }
        
        .drag-handle {
            color: #6c757d;
            font-size: 1.2em;
        }
        
        .category-list.edit-mode .drag-handle {
            color: #007bff;
        }
        
        .order-number {
            background-color: #007bff;
            color: white;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-sort me-2"></i>Kategori Sıralama Yöneticisi
                            </h4>
                            <button class="btn btn-light btn-sm" id="editBtn" onclick="toggleEditMode()">
                                <i class="fas fa-edit me-1"></i>Düzenle
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Kategorileri sürükleyip bırakarak sıralayabilirsiniz. Değişiklikleri kaydetmek için "Kaydet" butonuna tıklayın.
                        </div>
                        
                        <ul class="category-list list-unstyled" id="categoryList">
                             Categories will be loaded here 
                        </ul>
                        
                        <div class="text-center mt-3" id="loadingMsg">
                            <i class="fas fa-spinner fa-spin me-2"></i>Kategoriler yükleniyor...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let categories = [];
        let editMode = false;
        let draggedElement = null;

        // Load categories on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
        });

        // Load categories from database
        function loadCategories() {
            fetch('category-manager.php?action=get_categories')
                .then(response => response.json())
                .then(data => {
                    categories = data;
                    renderCategories();
                    document.getElementById('loadingMsg').style.display = 'none';
                })
                .catch(error => {
                    console.error('Error loading categories:', error);
                    document.getElementById('loadingMsg').innerHTML = 
                        '<i class="fas fa-exclamation-triangle text-danger me-2"></i>Kategoriler yüklenirken hata oluştu.';
                });
        }

        // Render categories
        function renderCategories() {
            const categoryList = document.getElementById('categoryList');
            categoryList.innerHTML = '';
            
            categories.forEach((category, index) => {
                const categoryItem = document.createElement('li');
                categoryItem.className = 'category-item';
                categoryItem.innerHTML = `
                    <div class="d-flex align-items-center">
                        <span class="order-number me-3">${index + 1}</span>
                        <span class="category-name">${category.name}</span>
                    </div>
                    <i class="fas fa-grip-vertical drag-handle"></i>
                `;
                categoryItem.dataset.categoryId = category.id;
                categoryList.appendChild(categoryItem);
            });
        }

        // Toggle edit mode
        function toggleEditMode() {
            editMode = !editMode;
            const editBtn = document.getElementById('editBtn');
            const categoryList = document.getElementById('categoryList');
            
            if (editMode) {
                editBtn.innerHTML = '<i class="fas fa-save me-1"></i>Kaydet';
                editBtn.className = 'btn btn-success btn-sm';
                categoryList.classList.add('edit-mode');
                enableDragDrop();
            } else {
                editBtn.innerHTML = '<i class="fas fa-edit me-1"></i>Düzenle';
                editBtn.className = 'btn btn-light btn-sm';
                categoryList.classList.remove('edit-mode');
                disableDragDrop();
                saveCategoryOrder();
            }
        }

        // Enable drag and drop
        function enableDragDrop() {
            const categoryItems = document.querySelectorAll('.category-item');
            categoryItems.forEach(item => {
                item.draggable = true;
                item.addEventListener('dragstart', handleDragStart);
                item.addEventListener('dragover', handleDragOver);
                item.addEventListener('drop', handleDrop);
                item.addEventListener('dragend', handleDragEnd);
            });
        }

        // Disable drag and drop
        function disableDragDrop() {
            const categoryItems = document.querySelectorAll('.category-item');
            categoryItems.forEach(item => {
                item.draggable = false;
                item.removeEventListener('dragstart', handleDragStart);
                item.removeEventListener('dragover', handleDragOver);
                item.removeEventListener('drop', handleDrop);
                item.removeEventListener('dragend', handleDragEnd);
            });
        }

        // Drag and drop handlers
        function handleDragStart(e) {
            draggedElement = this;
            this.classList.add('dragging');
        }

        function handleDragOver(e) {
            e.preventDefault();
        }

        function handleDrop(e) {
            e.preventDefault();
            if (this !== draggedElement) {
                const categoryList = document.getElementById('categoryList');
                const allItems = Array.from(categoryList.children);
                const draggedIndex = allItems.indexOf(draggedElement);
                const targetIndex = allItems.indexOf(this);
                
                if (draggedIndex < targetIndex) {
                    categoryList.insertBefore(draggedElement, this.nextSibling);
                } else {
                    categoryList.insertBefore(draggedElement, this);
                }
                
                // Update categories array order
                const draggedCategory = categories[draggedIndex];
                categories.splice(draggedIndex, 1);
                const newTargetIndex = draggedIndex < targetIndex ? targetIndex - 1 : targetIndex;
                categories.splice(newTargetIndex, 0, draggedCategory);
                
                // Re-render to update order numbers
                renderCategories();
                enableDragDrop(); // Re-enable drag drop after re-render
            }
        }

        function handleDragEnd(e) {
            this.classList.remove('dragging');
            draggedElement = null;
        }

        // Save category order to database
        function saveCategoryOrder() {
            const categoryOrders = categories.map(cat => cat.id);
            
            // Show loading state
            const editBtn = document.getElementById('editBtn');
            editBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Kaydediliyor...';
            editBtn.disabled = true;
            
            fetch('category-manager.php?action=update_order', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'category_orders=' + encodeURIComponent(JSON.stringify(categoryOrders))
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    showAlert('Kategori sıralaması başarıyla kaydedildi!', 'success');
                } else {
                    showAlert('Hata: ' + (data.error || 'Bilinmeyen hata'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error saving category order:', error);
                showAlert('Kategori sıralaması kaydedilirken hata oluştu.', 'danger');
            })
            .finally(() => {
                // Reset button state
                editBtn.innerHTML = '<i class="fas fa-edit me-1"></i>Düzenle';
                editBtn.className = 'btn btn-light btn-sm';
                editBtn.disabled = false;
            });
        }

        // Show alert message
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.querySelector('.card-body');
            container.insertBefore(alertDiv, container.firstChild);
            
            // Auto dismiss after 3 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 3000);
        }
    </script>
</body>
</html>
