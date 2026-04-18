<?php
// siparis.php - Order page
require_once 'db.php';

// Get table ID
$table_id = isset($_GET['table_id']) ? intval($_GET['table_id']) : 0;

// Get table information
$table = null;
if ($table_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM tables WHERE id = ?");
    $stmt->bind_param("i", $table_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $table = $result->fetch_assoc();
    $stmt->close();
}

// Redirect to main page if table not found
if (!$table) {
    header("Location: index.php");
    exit;
}

// Yazıcı ayarlarını al
$printer_settings = [];
$result = $conn->query("SELECT * FROM printer_settings ORDER BY id DESC LIMIT 1");
if ($result && $result->num_rows > 0) {
    $printer_settings = $result->fetch_assoc();
} else {
    // Varsayılan ayarlar
    $printer_settings = [
        'company_name' => 'Restaurant Adı',
        'company_address' => 'Örnek Mah. Örnek Cad. No:123',
        'company_phone' => '0 (212) 345 67 89',
        'footer_text' => 'Teşekkür Ederiz, Yine Bekleriz!',
        'receipt_width' => 58,
        'logo_alignment' => 'center',
        'logo_path' => null,
        'logo_width' => 200,
        'logo_height' => 100
    ];
}

// Kullanıcının yazdırma tercihini kontrol et (cookie'den)
$print_preference = isset($_COOKIE['print_preference']) ? $_COOKIE['print_preference'] : 'ask';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order - Table <?php echo $table['number']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background: linear-gradient(135deg, #2c3e50, #4a6580);
            color: white;
            padding: 15px 0;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .category-list {
            list-style: none;
            padding: 0;
        }
        .category-item {
            padding: 12px 15px;
            margin-bottom: 5px;
            background-color: #e9ecef;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            text-align: left;
            width: 100%;
        }
        .category-item:hover, .category-item.active {
            background: linear-gradient(135deg, #2c3e50, #4a6580);
            color: white;
        }
        .product-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 15px;
            transition: all 0.3s;
            cursor: pointer;
            background: white;
        }
        .product-card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
        }
        .product-available {
            border-left: 4px solid #28a745;
        }
        .product-unavailable {
            border-left: 4px solid #dc3545;
            opacity: 0.6;
        }
        .order-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            height: 100%;
        }
        .order-header {
            background: linear-gradient(135deg, #2c3e50, #4a6580);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .order-list {
            max-height: 250px;
            overflow-y: auto;
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
        }
        .order-item {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            border-radius: 6px;
            margin-bottom: 8px;
        }
        .order-summary {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .quantity-btn {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        .table-info {
            background: linear-gradient(135deg, #2c3e50, #4a6580);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .product-price {
            font-weight: bold;
            color: #2c3e50;
            font-size: 1.1em;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #dee2e6;
        }
        .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            font-size: 1.2em;
            font-weight: bold;
            border-top: 2px solid #2c3e50;
            margin-top: 10px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2c3e50, #4a6580);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #4a6580, #2c3e50);
        }
        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: none;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #20c997, #28a745);
        }
        .numpad {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 15px 0;
        }
        .numpad-btn {
            padding: 12px;
            font-size: 18px;
            font-weight: bold;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .numpad-btn:hover {
            background: #f8f9fa;
            border-color: #2c3e50;
        }
        .money-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        .money-btn:hover {
            background: linear-gradient(135deg, #20c997, #28a745);
        }
        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
        }
        .payment-btn {
            padding: 12px;
            text-align: center;
            background: white;
            border: 2px solid #dee2e6;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: bold;
        }
        .payment-btn.active {
            border-color: #2c3e50;
            background: #2c3e50;
            color: white;
        }
        .payment-btn:hover {
            border-color: #2c3e50;
        }
        .payment-icon {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .additional-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
        }
        .option-btn {
            padding: 12px;
            text-align: center;
            background: white;
            border: 2px solid #dee2e6;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: bold;
        }
        .option-btn:hover {
            border-color: #2c3e50;
            background: #2c3e50;
            color: white;
        }
        .option-icon {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .payment-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .payment-modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 500px;
            max-width: 90%;
        }
        .change-display {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            text-align: center;
            font-size: 1.2em;
            font-weight: bold;
        }
        .print-options {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .print-options label {
            margin-bottom: 0;
            font-weight: bold;
        }
        .print-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .print-modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 400px;
            max-width: 90%;
        }
        .option-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .option-modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 600px;
            max-width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .option-group {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }
        .option-group-title {
            font-weight: bold;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .option-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px;
            margin-bottom: 5px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .option-item:hover {
            background-color: #f8f9fa;
        }
        .option-item.selected {
            background-color: #e3f2fd;
            border-color: #2196f3;
        }
        .option-price {
            font-weight: bold;
            color: #28a745;
        }
        .option-required {
            color: #dc3545;
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="mb-0">Restaurant POS System</h1>
                <a href="index.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Tables
                </a>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Left Side - Menu -->
            <div class="col-md-8">
                <div class="table-info">
                    <h4 class="mb-0"><i class="fas fa-table me-2"></i>Table <?php echo $table['number']; ?> - Create Order</h4>
                </div>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Categories</h5>
                            </div>
                            <div class="card-body p-0">
                                <ul class="category-list" id="categoryList">
                                    <!-- Categories will be added here by JavaScript -->
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="products-container row g-3" id="productsContainer">
                            <!-- Products will be added here by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Order Summary -->
            <div class="col-md-4">
                <div class="order-container">
                    <div class="order-header">
                        <h3 class="mb-0 text-center"><i class="fas fa-receipt me-2"></i>ORDER SUMMARY</h3>
                    </div>
                    
                    <div class="order-list" id="orderItems">
                        <!-- Order items will be added here -->
                    </div>
                    
                    <div class="order-summary">
                        <div class="summary-item">
                            <span>Subtotal:</span>
                            <span id="subtotal">£0.00</span>
                        </div>
                        <div class="summary-total">
                            <span>TOTAL:</span>
                            <span id="orderTotal">£0.00</span>
                        </div>
                        
                        <!-- Print Options -->
                        <div class="print-options">
                            <label for="printPreference">Print:</label>
                            <select class="form-select form-select-sm" id="printPreference">
                                <option value="ask" <?php echo $print_preference == 'ask' ? 'selected' : ''; ?>>Ask every time</option>
                                <option value="always" <?php echo $print_preference == 'always' ? 'selected' : ''; ?>>Always print</option>
                                <option value="never" <?php echo $print_preference == 'never' ? 'selected' : ''; ?>>Never print</option>
                            </select>
                        </div>
                        
                        <!-- Additional Options -->
                        <div class="additional-options">
                            <div class="option-btn" onclick="orderPrint()">
                                <div class="option-icon">
                                    <i class="fas fa-receipt"></i>
                                </div>
                                <div>ORDER PRINT</div>
                            </div>
                            <div class="option-btn" onclick="openTheTill()">
                                <div class="option-icon">
                                    <i class="fas fa-cash-register"></i>
                                </div>
                                <div>OPEN THE TILL</div>
                            </div>
                        </div>
                        
                        <!-- Payment Methods -->
                        <div class="payment-methods">
                            <div class="payment-btn" id="cashBtn" onclick="showPaymentModal('cash')">
                                <div class="payment-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <div>CASH</div>
                            </div>
                            <div class="payment-btn" id="cardBtn" onclick="completePayment('card')">
                                <div class="payment-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <div>CARD</div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button class="btn btn-success btn-lg py-3" id="completeOrder" onclick="showPaymentModal('cash')">
                                <i class="fas fa-check-circle me-2"></i>PAYMENT
                            </button>
                            <button class="btn btn-outline-danger" id="clearOrder">
                                <i class="fas fa-trash me-2"></i>CLEAR ORDER
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="payment-modal" id="paymentModal">
        <div class="payment-modal-content">
            <h3 class="text-center mb-4">Cash Payment</h3>
            
            <div class="change-display">
                <div>Total: <span id="modalTotal">£0.00</span></div>
                <div>Amount Paid: <span id="amountPaid">£0.00</span></div>
                <div>Change: <span id="changeAmount">£0.00</span></div>
            </div>
            
            <div class="numpad">
                <button class="numpad-btn" onclick="appendToPaymentAmount('1')">1</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('2')">2</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('3')">3</button>
                <button class="numpad-btn money-btn" onclick="addMoneyAmount(5)">£5</button>
                
                <button class="numpad-btn" onclick="appendToPaymentAmount('4')">4</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('5')">5</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('6')">6</button>
                <button class="numpad-btn money-btn" onclick="addMoneyAmount(10)">£10</button>
                
                <button class="numpad-btn" onclick="appendToPaymentAmount('7')">7</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('8')">8</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('9')">9</button>
                <button class="numpad-btn money-btn" onclick="addMoneyAmount(20)">£20</button>
                
                <button class="numpad-btn" onclick="appendToPaymentAmount('.')">.</button>
                <button class="numpad-btn" onclick="appendToPaymentAmount('0')">0</button>
                <button class="numpad-btn" onclick="clearPaymentAmount()">
                    <i class="fas fa-backspace"></i>
                </button>
                <button class="numpad-btn money-btn" onclick="addMoneyAmount(50)">£50</button>
            </div>
            
            <div class="d-grid gap-2 mt-3">
                <button class="btn btn-success" onclick="completePayment('cash')">
                    COMPLETE PAYMENT
                </button>
                <button class="btn btn-secondary" onclick="hidePaymentModal()">
                    CANCEL
                </button>
            </div>
        </div>
    </div>

    <!-- Print Modal -->
    <div class="print-modal" id="printModal">
        <div class="print-modal-content">
            <h3 class="text-center mb-4">Print Receipt</h3>
            
            <p class="text-center">Do you want to print the receipt?</p>
            
            <div class="d-grid gap-2 mt-4">
                <button class="btn btn-success" onclick="handlePrintResponse(true)">
                    YES, PRINT
                </button>
                <button class="btn btn-secondary" onclick="handlePrintResponse(false)">
                    NO, THANKS
                </button>
                <button class="btn btn-outline-primary" onclick="setPrintPreference()">
                    REMEMBER MY CHOICE
                </button>
            </div>
        </div>
    </div>

    <!-- Product Options Modal -->
    <div class="option-modal" id="optionModal">
        <div class="option-modal-content">
            <h3 class="text-center mb-4" id="optionModalTitle">Product Options</h3>
            
            <div id="optionGroups">
                <!-- Option groups will be added here -->
            </div>
            
            <div class="d-grid gap-2 mt-4">
                <button class="btn btn-success" id="addToOrderWithOptions">
                    ADD TO ORDER
                </button>
                <button class="btn btn-secondary" onclick="hideOptionModal()">
                    CANCEL
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let categories = [];
        let products = [];
        let currentTableId = <?php echo $table_id; ?>;
        let currentOrder = [];
        let paymentAmount = '';
        let paymentMethod = '';
        let shouldPrint = false;
        let printPreference = '<?php echo $print_preference; ?>';
        let currentProduct = null;
        let selectedOptions = {};

        // When page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
            document.getElementById('clearOrder').addEventListener('click', clearOrder);
            
            // Yazdırma tercihi değiştiğinde cookie'yi güncelle
            document.getElementById('printPreference').addEventListener('change', function() {
                const preference = this.value;
                document.cookie = `print_preference=${preference}; expires=${new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString()}; path=/`;
                printPreference = preference;
            });
        });

        // Load categories
        function loadCategories() {
            fetch('db.php?action=get_categories')
                .then(response => response.json())
                .then(data => {
                    categories = data;
                    renderCategories();
                })
                .catch(error => {
                    console.error('Error loading categories:', error);
                    alert('Error loading categories. Please refresh the page.');
                });
        }

        // Load products
        function loadProducts(categoryId) {
            fetch(`db.php?action=get_products&category_id=${categoryId}`)
                .then(response => response.json())
                .then(data => {
                    products = data;
                    showProducts(categoryId);
                })
                .catch(error => {
                    console.error('Error loading products:', error);
                    alert('Error loading products. Please refresh the page.');
                });
        }

        // Display categories
        function renderCategories() {
            const categoryList = document.getElementById('categoryList');
            categoryList.innerHTML = '';
            
            categories.forEach(category => {
                const categoryItem = document.createElement('li');
                categoryItem.className = 'category-item';
                categoryItem.textContent = category.name;
                categoryItem.addEventListener('click', () => {
                    loadProducts(category.id);
                    
                    // Highlight active category
                    document.querySelectorAll('.category-item').forEach(item => {
                        item.classList.remove('active');
                    });
                    categoryItem.classList.add('active');
                });
                
                if (categories[0] && categories[0].id === category.id) {
                    categoryItem.classList.add('active');
                    loadProducts(category.id);
                }
                
                categoryList.appendChild(categoryItem);
            });
        }

        // Display products
        function showProducts(categoryId) {
            const productsContainer = document.getElementById('productsContainer');
            productsContainer.innerHTML = '';
            
            const categoryProducts = products.filter(product => product.category_id == categoryId);
            
            if (categoryProducts.length === 0) {
                productsContainer.innerHTML = '<div class="col-12"><p class="text-center p-3">No products in this category.</p></div>';
                return;
            }
            
            categoryProducts.forEach(product => {
                const productCol = document.createElement('div');
                productCol.className = 'col-md-4 col-sm-6';
                
                productCol.innerHTML = `
                    <div class="product-card card ${product.available ? 'product-available' : 'product-unavailable'}" onclick="showProductOptions(${product.id})">
                        <div class="card-body text-center p-3">
                            <div class="mb-2">
                                <i class="fas fa-utensils fa-2x text-secondary"></i>
                            </div>
                            <h6 class="card-title mb-2">${product.name}</h6>
                            <p class="product-price mb-3">£${product.price}</p>
                            ${!product.available ? `<span class="badge bg-danger">Out of Stock</span>` : ''}
                        </div>
                    </div>
                `;
                
                productsContainer.appendChild(productCol);
            });
        }

        // Show product options modal
        function showProductOptions(productId) {
            const product = products.find(p => p.id === productId);
            if (!product || !product.available) return;
            
            currentProduct = product;
            selectedOptions = {};
            
            // Show loading in modal
            document.getElementById('optionModalTitle').textContent = `Options for ${product.name}`;
            document.getElementById('optionGroups').innerHTML = '<p class="text-center">Loading options...</p>';
            document.getElementById('optionModal').style.display = 'flex';
            
            // Load product options
            fetch(`db.php?action=get_product_options&product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    renderProductOptions(data);
                })
                .catch(error => {
                    console.error('Error loading product options:', error);
                    document.getElementById('optionGroups').innerHTML = '<p class="text-center">Error loading options. Please try again.</p>';
                });
        }

        // Render product options
        function renderProductOptions(optionGroups) {
            const optionGroupsContainer = document.getElementById('optionGroups');
            optionGroupsContainer.innerHTML = '';
            
            if (optionGroups.length === 0) {
                // No options, add directly to order
                addToOrder(currentProduct.id);
                hideOptionModal();
                return;
            }
            
            optionGroups.forEach(group => {
                const groupDiv = document.createElement('div');
                groupDiv.className = 'option-group';
                
                const groupTitle = document.createElement('div');
                groupTitle.className = 'option-group-title';
                groupTitle.innerHTML = `
                    <span>${group.name}</span>
                    ${group.is_required ? '<span class="option-required">REQUIRED</span>' : ''}
                `;
                
                groupDiv.appendChild(groupTitle);
                
                // Add options
                group.options.forEach(option => {
                    const optionItem = document.createElement('div');
                    optionItem.className = 'option-item';
                    optionItem.dataset.groupId = group.id;
                    optionItem.dataset.optionId = option.id;
                    optionItem.innerHTML = `
                        <span>${option.name}</span>
                        <span class="option-price">${option.price > 0 ? '+£' + option.price : 'FREE'}</span>
                    `;
                    
                    optionItem.addEventListener('click', function() {
                        toggleOptionSelection(this, group);
                    });
                    
                    groupDiv.appendChild(optionItem);
                });
                
                // Add selection info if multiple selections allowed
                if (group.max_selections > 1) {
                    const selectionInfo = document.createElement('div');
                    selectionInfo.className = 'text-muted small mt-2';
                    selectionInfo.textContent = `Select ${group.min_selections} to ${group.max_selections} options`;
                    groupDiv.appendChild(selectionInfo);
                }
                
                optionGroupsContainer.appendChild(groupDiv);
            });
        }

        // Toggle option selection
        function toggleOptionSelection(optionElement, group) {
            const groupId = optionElement.dataset.groupId;
            const optionId = optionElement.dataset.optionId;
            
            if (!selectedOptions[groupId]) {
                selectedOptions[groupId] = [];
            }
            
            const optionIndex = selectedOptions[groupId].indexOf(optionId);
            
            if (optionIndex === -1) {
                // Add option if not exceeding max selections
                if (selectedOptions[groupId].length < group.max_selections) {
                    selectedOptions[groupId].push(optionId);
                    optionElement.classList.add('selected');
                } else if (group.max_selections === 1) {
                    // Replace selection if only one allowed
                    const previousOption = document.querySelector(`.option-item[data-group-id="${groupId}"].selected`);
                    if (previousOption) {
                        previousOption.classList.remove('selected');
                        const prevOptionId = previousOption.dataset.optionId;
                        const prevIndex = selectedOptions[groupId].indexOf(prevOptionId);
                        if (prevIndex !== -1) {
                            selectedOptions[groupId].splice(prevIndex, 1);
                        }
                    }
                    selectedOptions[groupId].push(optionId);
                    optionElement.classList.add('selected');
                }
            } else {
                // Remove option
                selectedOptions[groupId].splice(optionIndex, 1);
                optionElement.classList.remove('selected');
            }
            
            // Check if required options are selected
            validateOptions(group);
        }

        // Validate options for a group
        function validateOptions(group) {
            const hasRequiredSelections = !group.is_required || 
                (selectedOptions[group.id] && selectedOptions[group.id].length >= group.min_selections);
            
            const addButton = document.getElementById('addToOrderWithOptions');
            addButton.disabled = !hasRequiredSelections;
            
            if (!hasRequiredSelections) {
                addButton.title = `Please select at least ${group.min_selections} options from ${group.name}`;
            } else {
                addButton.title = '';
            }
        }

        // Hide option modal
        function hideOptionModal() {
            document.getElementById('optionModal').style.display = 'none';
            currentProduct = null;
            selectedOptions = {};
        }

        // Add product to order with selected options
        function addToOrderWithOptions() {
            if (!currentProduct) return;
            
            // Get selected options details
            const options = [];
            let optionsTotal = 0;
            
            for (const groupId in selectedOptions) {
                if (selectedOptions[groupId].length > 0) {
                    const groupElement = document.querySelector(`.option-group:has([data-group-id="${groupId}"])`);
                    const groupName = groupElement.querySelector('.option-group-title span').textContent;
                    
                    selectedOptions[groupId].forEach(optionId => {
                        const optionElement = document.querySelector(`.option-item[data-option-id="${optionId}"]`);
                        const optionName = optionElement.querySelector('span:first-child').textContent;
                        const optionPriceText = optionElement.querySelector('.option-price').textContent;
                        const optionPrice = optionPriceText.includes('+£') ? 
                            parseFloat(optionPriceText.replace('+£', '')) : 0;
                        
                        options.push({
                            id: optionId,
                            name: `${groupName}: ${optionName}`,
                            price: optionPrice
                        });
                        
                        optionsTotal += optionPrice;
                    });
                }
            }
            
            // Add to order
            const existingItemIndex = currentOrder.findIndex(item => 
                item.product_id === currentProduct.id && 
                JSON.stringify(item.options) === JSON.stringify(options)
            );
            
            if (existingItemIndex !== -1) {
                // Increment quantity if same product with same options exists
                currentOrder[existingItemIndex].quantity += 1;
            } else {
                // Add new item
                currentOrder.push({
                    product_id: currentProduct.id,
                    name: currentProduct.name,
                    price: parseFloat(currentProduct.price),
                    quantity: 1,
                    options: options,
                    options_total: optionsTotal
                });
            }
            
            updateOrderDisplay();
            hideOptionModal();
        }

        // Add product to order (without options)
        function addToOrder(productId) {
            const product = products.find(p => p.id === productId);
            if (!product || !product.available) return;
            
            // Check if product has options
            fetch(`db.php?action=get_product_options&product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        // Show options modal
                        showProductOptions(productId);
                    } else {
                        // Add directly to order
                        const existingItem = currentOrder.find(item => item.product_id === productId && !item.options);
                        
                        if (existingItem) {
                            existingItem.quantity += 1;
                        } else {
                            currentOrder.push({
                                product_id: product.id,
                                name: product.name,
                                price: parseFloat(product.price),
                                quantity: 1,
                                options: [],
                                options_total: 0
                            });
                        }
                        
                        updateOrderDisplay();
                    }
                })
                .catch(error => {
                    console.error('Error checking product options:', error);
                    
                    // Fallback: add directly to order
                    const existingItem = currentOrder.find(item => item.product_id === productId && !item.options);
                    
                    if (existingItem) {
                        existingItem.quantity += 1;
                    } else {
                        currentOrder.push({
                            product_id: product.id,
                            name: product.name,
                            price: parseFloat(product.price),
                            quantity: 1,
                            options: [],
                            options_total: 0
                        });
                    }
                    
                    updateOrderDisplay();
                });
        }

        // Update order display
        function updateOrderDisplay() {
            const orderItems = document.getElementById('orderItems');
            const orderTotal = document.getElementById('orderTotal');
            const subtotal = document.getElementById('subtotal');
            
            orderItems.innerHTML = '';
            let total = 0;
            
            if (currentOrder.length === 0) {
                orderItems.innerHTML = '<p class="text-center p-3">No items in your order.</p>';
            } else {
                currentOrder.forEach((item, index) => {
                    const itemBasePrice = item.price * item.quantity;
                    const itemOptionsPrice = item.options_total * item.quantity;
                    const itemTotal = itemBasePrice + itemOptionsPrice;
                    total += itemTotal;
                    
                    const orderItem = document.createElement('div');
                    orderItem.className = 'order-item';
                    orderItem.innerHTML = `
                        <div>
                            <span class="fw-bold">${item.quantity}x</span> ${item.name}
                            ${item.options && item.options.length > 0 ? `
                                <br>
                                <small class="text-muted">
                                    ${item.options.map(opt => opt.name).join(', ')}
                                </small>
                            ` : ''}
                            <br>
                            <small class="text-muted">£${item.price.toFixed(2)} each</small>
                        </div>
                        <div class="quantity-controls">
                            <button class="btn btn-sm btn-outline-secondary quantity-btn decrease-item" data-index="${index}">
                                <i class="fas fa-minus"></i>
                            </button>
                            <span class="mx-2 fw-bold">${item.quantity}</span>
                            <button class="btn btn-sm btn-outline-secondary quantity-btn increase-item" data-index="${index}">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button class="btn btn-sm btn-danger ms-2 remove-item" data-index="${index}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    `;
                    
                    orderItems.appendChild(orderItem);
                });
                
                // Add event listeners to decrease buttons
                document.querySelectorAll('.decrease-item').forEach(button => {
                    button.addEventListener('click', function() {
                        const index = parseInt(this.getAttribute('data-index'));
                        decreaseOrderItem(index);
                    });
                });
                
                // Add event listeners to increase buttons
                document.querySelectorAll('.increase-item').forEach(button => {
                    button.addEventListener('click', function() {
                        const index = parseInt(this.getAttribute('data-index'));
                        increaseOrderItem(index);
                    });
                });
                
                // Add event listeners to remove buttons
                document.querySelectorAll('.remove-item').forEach(button => {
                    button.addEventListener('click', function() {
                        const index = parseInt(this.getAttribute('data-index'));
                        removeOrderItem(index);
                    });
                });
            }
            
            subtotal.textContent = '£' + total.toFixed(2);
            orderTotal.textContent = '£' + total.toFixed(2);
        }

        // Decrease item quantity
        function decreaseOrderItem(index) {
            if (currentOrder[index].quantity > 1) {
                currentOrder[index].quantity -= 1;
            } else {
                currentOrder.splice(index, 1);
            }
            updateOrderDisplay();
        }

        // Increase item quantity
        function increaseOrderItem(index) {
            currentOrder[index].quantity += 1;
            updateOrderDisplay();
        }

        // Remove item from order
        function removeOrderItem(index) {
            currentOrder.splice(index, 1);
            updateOrderDisplay();
        }

        // Clear order
        function clearOrder() {
            if (confirm('Are you sure you want to clear the order?')) {
                currentOrder = [];
                updateOrderDisplay();
            }
        }

        // Show payment modal
        function showPaymentModal(method) {
            if (currentOrder.length === 0) {
                alert('Your order is empty.');
                return;
            }
            
            paymentMethod = method;
            paymentAmount = '';
            
            const total = calculateTotal();
            document.getElementById('modalTotal').textContent = '£' + total.toFixed(2);
            document.getElementById('amountPaid').textContent = '£0.00';
            document.getElementById('changeAmount').textContent = '£0.00';
            
            document.getElementById('paymentModal').style.display = 'flex';
        }

        // Hide payment modal
        function hidePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        // Append to payment amount
        function appendToPaymentAmount(value) {
            if (value === '.' && paymentAmount.includes('.')) {
                return; // Only one decimal point allowed
            }
            
            if (paymentAmount === '0' && value !== '.') {
                paymentAmount = value; // Replace initial zero
            } else {
                paymentAmount += value;
            }
            
            updatePaymentDisplay();
        }

        // Add money amount
        function addMoneyAmount(amount) {
            const currentAmount = paymentAmount ? parseFloat(paymentAmount) : 0;
            paymentAmount = (currentAmount + amount).toFixed(2);
            updatePaymentDisplay();
        }

        // Clear payment amount
        function clearPaymentAmount() {
            paymentAmount = '';
            updatePaymentDisplay();
        }

        // Update payment display
        function updatePaymentDisplay() {
            const amount = paymentAmount ? parseFloat(paymentAmount) : 0;
            const total = calculateTotal();
            const change = amount - total;
            
            document.getElementById('amountPaid').textContent = '£' + amount.toFixed(2);
            document.getElementById('changeAmount').textContent = '£' + (change > 0 ? change.toFixed(2) : '0.00');
        }

        // Calculate total
        function calculateTotal() {
            return currentOrder.reduce((sum, item) => {
                const itemBasePrice = item.price * item.quantity;
                const itemOptionsPrice = item.options_total * item.quantity;
                return sum + itemBasePrice + itemOptionsPrice;
            }, 0);
        }

        // Complete payment
        function completePayment(method) {
            if (method === 'cash') {
                const amount = paymentAmount ? parseFloat(paymentAmount) : 0;
                const total = calculateTotal();
                
                if (amount < total) {
                    alert('Amount paid is less than the total. Please enter a sufficient amount.');
                    return;
                }
            }
            
            paymentMethod = method;
            
            // Create FormData
            const formData = new FormData();
            formData.append('table_id', currentTableId);
            formData.append('items', JSON.stringify(currentOrder));
            formData.append('payment_method', paymentMethod);
            
            if (paymentMethod === 'cash' && paymentAmount) {
                formData.append('amount_paid', paymentAmount);
            }
            
            // Send AJAX request
            fetch('db.php?action=add_order', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update table status to available
                    updateTableStatus(currentTableId, 'available');
                    
                    // Yazdırma tercihine göre işlem yap
                    handlePrintAfterPayment();
                    
                    // Clear order and close modal
                    currentOrder = [];
                    updateOrderDisplay();
                    hidePaymentModal();
                    
                    // Show success message
                    if (paymentMethod === 'cash') {
                        const total = calculateTotal();
                        const amount = parseFloat(paymentAmount);
                        const change = amount - total;
                        
                        alert(`Payment successful! Change: £${change.toFixed(2)}`);
                    } else {
                        alert('Card payment successful!');
                    }
                    
                    // Redirect to main page
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 2000);
                } else {
                    alert('Error saving order: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error sending order:', error);
                alert('Error sending order. Please try again.');
            });
        }

        // Yazdırma işlemini yönet
        function handlePrintAfterPayment() {
            if (printPreference === 'always') {
                // Her zaman yazdır
                orderPrint();
            } else if (printPreference === 'never') {
                // Hiç yazdırma
                // Nothing to do
            } else {
                // Her seferinde sor
                document.getElementById('printModal').style.display = 'flex';
            }
        }

        // Yazdırma modalından gelen yanıtı işle
        function handlePrintResponse(print) {
            document.getElementById('printModal').style.display = 'none';
            if (print) {
                orderPrint();
            }
        }

        // Yazdırma tercihini kalıcı olarak ayarla
        function setPrintPreference() {
            const remember = confirm("Do you want to always use this choice?");
            if (remember) {
                const newPreference = shouldPrint ? 'always' : 'never';
                document.cookie = `print_preference=${newPreference}; expires=${new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString()}; path=/`;
                printPreference = newPreference;
                document.getElementById('printPreference').value = newPreference;
            }
            document.getElementById('printModal').style.display = 'none';
        }

        // Update table status
        function updateTableStatus(tableId, status) {
            const formData = new FormData();
            formData.append('table_id', tableId);
            formData.append('status', status);
            
            fetch('db.php?action=update_table_status', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.error('Error updating table status:', data.error);
                }
            })
            .catch(error => {
                console.error('Error updating table status:', error);
            });
        }

        // Order Print function
        function orderPrint() {
            if (currentOrder.length === 0) {
                alert('No items to print.');
                return;
            }
            
            // Yazıcı ayarlarını kullanarak fiş oluştur
            let receiptContent = `
                <div style="font-family: Arial, sans-serif; max-width: ${printerSettings.receipt_width}mm; margin: 0 auto; padding: 10px;">
                    <div style="text-align: ${printerSettings.logo_alignment}; margin-bottom: 10px;">
            `;
            
            // Logo ekle (eğer varsa)
            if (printerSettings.logo_path) {
                receiptContent += `
                    <img src="${printerSettings.logo_path}" 
                         style="max-width: ${printerSettings.logo_width}px; max-height: ${printerSettings.logo_height}px; margin-bottom: 10px;">
                `;
            }
            
            receiptContent += `
                    </div>
                    <h2 style="text-align: center; margin-bottom: 5px; font-size: 18px;">${printerSettings.company_name}</h2>
                    <p style="text-align: center; margin-bottom: 5px; font-size: 12px;">${printerSettings.company_address}</p>
                    <p style="text-align: center; margin-bottom: 15px; font-size: 12px;">${printerSettings.company_phone}</p>
                    <hr style="margin: 10px 0; border-top: 1px dashed #000;">
                    <p style="text-align: center; margin-bottom: 10px; font-size: 12px;">
                        Table: ${document.querySelector('.table-info h4').textContent.replace('Table ', '').replace(' - Create Order', '')}<br>
                        Date: ${new Date().toLocaleString()}
                    </p>
                    <hr style="margin: 10px 0; border-top: 1px dashed #000;">
            `;
            
            // Sipariş öğelerini ekle
            currentOrder.forEach(item => {
                receiptContent += `
                    <div style="margin-bottom: 10px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px;">
                            <span>${item.quantity}x ${item.name}</span>
                            <span>£${(item.price * item.quantity).toFixed(2)}</span>
                        </div>
                `;
                
                // Opsiyonları ekle
                if (item.options && item.options.length > 0) {
                    item.options.forEach(option => {
                        receiptContent += `
                            <div style="display: flex; justify-content: space-between; margin-left: 15px; font-size: 11px; color: #666;">
                                <span>• ${option.name}</span>
                                <span>${option.price > 0 ? '+£' + (option.price * item.quantity).toFixed(2) : ''}</span>
                            </div>
                        `;
                    });
                }
                
                receiptContent += `</div>`;
            });
            
            const total = calculateTotal();
            
            receiptContent += `
                    <hr style="margin: 10px 0; border-top: 1px dashed #000;">
                    <div style="display: flex; justify-content: space-between; font-weight: bold; margin-bottom: 15px; font-size: 14px;">
                        <span>TOTAL:</span>
                        <span>£${total.toFixed(2)}</span>
                    </div>
                    <p style="text-align: center; font-size: 11px; margin-top: 15px;">${printerSettings.footer_text}</p>
                </div>
            `;
            
            // Yazdırma penceresini aç
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Print Receipt</title>
                        <style>
                            @media print {
                                body { 
                                    margin: 0; 
                                    padding: 0; 
                                    font-size: 12px; 
                                }
                                @page {
                                    margin: 0;
                                    size: ${printerSettings.receipt_width}mm auto;
                                }
                            }
                        </style>
                    </head>
                    <body onload="window.print(); setTimeout(() => window.close(), 500);">
                        ${receiptContent}
                    </body>
                </html>
            `);
            printWindow.document.close();
        }
        
        // Open The Till function
        function openTheTill() {
            alert('Cash drawer opened successfully!');
            // In a real POS system, this would send a command to the cash drawer
        }
        
        // Printer settings from PHP
        const printerSettings = <?php echo json_encode($printer_settings); ?>;
        
        // Add event listener for the options modal add button
        document.getElementById('addToOrderWithOptions').addEventListener('click', addToOrderWithOptions);
    </script>
</body>
</html>