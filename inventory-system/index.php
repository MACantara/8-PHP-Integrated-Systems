<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Integrated Systems</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body class="bg-gray-100">
    <?php 
    require_once '../shared/config/config.php';
    require_once '../shared/components/UIComponents.php';
    require_once 'models/Inventory.php';
    require_once '../shared/classes/DataExchangeService.php';
    
    $inventory = new Inventory();
    $dataExchange = new DataExchangeService();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create_product':
                $data = [
                    'name' => $_POST['name'],
                    'category' => $_POST['category'],
                    'product_code' => $_POST['sku'],
                    'description' => $_POST['description'],
                    'stock_quantity' => (int)$_POST['quantity'],
                    'min_stock_level' => (int)$_POST['min_quantity'],
                    'unit_price' => (float)$_POST['unit_price'],
                    'supplier' => $_POST['supplier'] === 'other' ? $_POST['supplier_manual'] : $_POST['supplier']
                ];
                
                if ($inventory->create($data)) {
                    // Auto-create financial transaction for inventory purchase
                    $totalCost = $data['stock_quantity'] * $data['unit_price'];
                    if ($totalCost > 0) {
                        $transactionData = [
                            'type' => 'expense',
                            'category' => 'inventory_purchase',
                            'amount' => $totalCost,
                            'description' => "Inventory purchase: {$data['name']} (Qty: {$data['stock_quantity']} @ $" . number_format($data['unit_price'], 2) . ")",
                            'reference_system' => 'inventory',
                            'reference_id' => null, // Will be set after product creation
                            'supplier' => $data['supplier'],
                            'transaction_date' => date('Y-m-d H:i:s')
                        ];
                        $dataExchange->autoCreateTransaction($transactionData);
                    }
                    
                    // Notify other systems about new product
                    $dataExchange->notifyProductAdded($data);
                    header('Location: index.php?success=Product added successfully');
                    exit;
                }
                break;
                
            case 'update_product':
                $productId = (int)$_POST['product_id'];
                $data = [
                    'name' => $_POST['name'],
                    'category' => $_POST['category'],
                    'product_code' => $_POST['sku'],
                    'description' => $_POST['description'],
                    'stock_quantity' => (int)$_POST['quantity'],
                    'min_stock_level' => (int)$_POST['min_quantity'],
                    'unit_price' => (float)$_POST['unit_price'],
                    'supplier' => $_POST['supplier']
                ];
                
                if ($inventory->update($productId, $data)) {
                    header('Location: index.php?success=Product updated successfully');
                    exit;
                }
                break;
                
            case 'delete_product':
                $productId = (int)$_POST['product_id'];
                if ($inventory->delete($productId)) {
                    header('Location: index.php?success=Product deleted successfully');
                    exit;
                }
                break;
                
            case 'adjust_stock':
                $productId = (int)$_POST['product_id'];
                $adjustment = (int)$_POST['adjustment'];
                $reason = $_POST['reason'];
                
                $product = $inventory->findById($productId);
                if ($product) {
                    $newQuantity = max(0, $product['stock_quantity'] + $adjustment);
                    if ($inventory->update($productId, ['stock_quantity' => $newQuantity])) {
                        // Log stock adjustment
                        $logData = [
                            'product_id' => $productId,
                            'old_quantity' => $product['stock_quantity'],
                            'new_quantity' => $newQuantity,
                            'adjustment' => $adjustment,
                            'reason' => $reason,
                            'adjusted_at' => date('Y-m-d H:i:s')
                        ];
                        $dataExchange->logStockAdjustment($logData);
                        
                        header('Location: index.php?success=Stock adjusted successfully');
                        exit;
                    }
                }
                break;
        }
    }
    
    // Fetch data
    $products = $inventory->findAll();
    $lowStockProducts = $inventory->getLowStockProducts();
    $categories = $inventory->getCategories();
    $suppliers = $dataExchange->getSuppliers(); // Get suppliers from CRM
    
    // Get statistics
    $totalProducts = count($products);
    $lowStockCount = count($lowStockProducts);
    $totalValue = array_sum(array_map(function($p) { return $p['stock_quantity'] * $p['unit_price']; }, $products));
    ?>
    
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Inventory Management System</h1>
            <div class="space-x-4">
                <button onclick="openProductModal()" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded-md">
                    <i class="bi bi-plus"></i> Add Product
                </button>
                <a href="../admin-dashboard/" class="hover:text-blue-200">Admin Dashboard</a>
                <a href="/" class="hover:text-blue-200">Home</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <!-- Success Message -->
        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border border-green-200 rounded-md p-4 mb-6">
                <div class="flex">
                    <i class="bi bi-check-circle text-green-400"></i>
                    <div class="ml-3">
                        <p class="text-sm text-green-700"><?= htmlspecialchars($_GET['success']) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <i class="bi bi-box text-2xl text-blue-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Products</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $totalProducts ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-red-100 rounded-lg">
                        <i class="bi bi-exclamation-triangle text-2xl text-red-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Low Stock Items</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $lowStockCount ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <i class="bi bi-currency-dollar text-2xl text-green-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Inventory Value</p>
                        <p class="text-2xl font-bold text-gray-900">$<?= number_format($totalValue, 2) ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <i class="bi bi-tags text-2xl text-yellow-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Categories</p>
                        <p class="text-2xl font-bold text-gray-900"><?= count($categories) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <?php if (!empty($lowStockProducts)): ?>
        <div class="bg-red-50 border border-red-200 rounded-md p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="bi bi-exclamation-triangle text-red-400"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Low Stock Alert</h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>The following items are running low on stock:</p>
                        <ul class="list-disc list-inside mt-1">
                            <?php foreach ($lowStockProducts as $product): ?>
                                <li><?= htmlspecialchars($product['name']) ?> (<?= $product['quantity'] ?> remaining, min: <?= $product['min_quantity'] ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Products Table -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Inventory Products</h3>
            </div>
            
            <div class="p-6">
                <?php
                $headers = ['Name', 'Category', 'SKU', 'Quantity', 'Min Qty', 'Unit Price', 'Total Value', 'Status', 'Actions'];
                $rows = [];
                
                foreach ($products as $product) {
                    $totalValue = $product['stock_quantity'] * $product['unit_price'];
                    $status = $product['stock_quantity'] <= $product['min_stock_level'] ? 'Low Stock' : 'In Stock';
                    $statusClass = $product['stock_quantity'] <= $product['min_stock_level'] ? 'danger' : 'success';
                    
                    $rows[] = [
                        'id' => $product['id'],
                        'data' => [
                            htmlspecialchars($product['name']),
                            htmlspecialchars($product['category']),
                            htmlspecialchars($product['product_code']),
                            $product['stock_quantity'],
                            $product['min_stock_level'],
                            '$' . number_format($product['unit_price'], 2),
                            '$' . number_format($totalValue, 2),
                            UIComponents::getStatusBadge($status, $statusClass),
                            '<div class="flex space-x-2">
                                <button onclick="editProduct(' . $product['id'] . ')" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button onclick="adjustStock(' . $product['id'] . ')" class="text-green-600 hover:text-green-900" title="Adjust Stock">
                                    <i class="bi bi-arrow-up-down"></i>
                                </button>
                                <button onclick="deleteProduct(' . $product['id'] . ')" class="text-red-600 hover:text-red-900" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>'
                        ]
                    ];
                }
                
                echo UIComponents::getTable($headers, $rows, []);
                ?>
            </div>
        </div>

        <!-- Product Modal -->
    <div id="productModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 mb-4" id="productModalTitle">Add Product</h3>
                    <form method="POST" id="productForm">
                        <input type="hidden" name="action" id="productAction" value="create_product">
                        <input type="hidden" name="product_id" id="productId">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Product Name</label>
                                <input type="text" name="name" id="productName" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Category</label>
                                <select name="category" id="productCategory" required 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Category</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Furniture">Furniture</option>
                                    <option value="Supplies">Supplies</option>
                                    <option value="Food & Beverage">Food & Beverage</option>
                                    <option value="Cleaning">Cleaning</option>
                                    <option value="Maintenance">Maintenance</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">SKU</label>
                                <input type="text" name="sku" id="productSku" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Supplier</label>
                                <select name="supplier" id="productSupplier" 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Supplier...</option>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <option value="<?= htmlspecialchars($supplier['company']) ?>">
                                            <?= htmlspecialchars($supplier['company']) ?> 
                                            (<?= htmlspecialchars($supplier['first_name'] . ' ' . $supplier['last_name']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other (Manual Entry)</option>
                                </select>
                                <input type="text" name="manual_supplier" id="manualSupplier" placeholder="Enter supplier name..." 
                                       class="mt-2 hidden block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Quantity</label>
                                <input type="number" name="quantity" id="productQuantity" min="0" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Minimum Quantity</label>
                                <input type="number" name="min_quantity" id="productMinQuantity" min="0" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Unit Price</label>
                                <input type="number" name="unit_price" id="productUnitPrice" step="0.01" min="0" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Description</label>
                                <textarea name="description" id="productDescription" rows="3" 
                                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-2 mt-6">
                            <button type="button" onclick="closeProductModal()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                                Cancel
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                Save Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Stock Adjustment Modal -->
    <div id="stockModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-md shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Adjust Stock</h3>
                    <form method="POST" id="stockForm">
                        <input type="hidden" name="action" value="adjust_stock">
                        <input type="hidden" name="product_id" id="stockProductId">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Product</label>
                                <input type="text" id="stockProductName" readonly 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Current Quantity</label>
                                <input type="text" id="stockCurrentQuantity" readonly 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Adjustment (+/-)</label>
                                <input type="number" name="adjustment" id="stockAdjustment" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       placeholder="e.g., +10 or -5">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Reason</label>
                                <select name="reason" required 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Reason</option>
                                    <option value="Stock Received">Stock Received</option>
                                    <option value="Stock Used">Stock Used</option>
                                    <option value="Damaged/Lost">Damaged/Lost</option>
                                    <option value="Inventory Count">Inventory Count</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-2 mt-6">
                            <button type="button" onclick="closeStockModal()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                                Cancel
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                                Adjust Stock
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    const products = <?= json_encode($products) ?>;

    function openProductModal() {
        document.getElementById('productForm').reset();
        document.getElementById('productAction').value = 'create_product';
        document.getElementById('productModalTitle').textContent = 'Add Product';
        document.getElementById('productModal').classList.remove('hidden');
    }

    function editProduct(productId) {
        const product = products.find(p => p.id == productId);
        if (product) {
            document.getElementById('productAction').value = 'update_product';
            document.getElementById('productId').value = product.id;
            document.getElementById('productModalTitle').textContent = 'Edit Product';
            document.getElementById('productName').value = product.name;
            document.getElementById('productCategory').value = product.category;
            document.getElementById('productSku').value = product.product_code;
            document.getElementById('productSupplier').value = product.supplier || '';
            document.getElementById('productQuantity').value = product.stock_quantity;
            document.getElementById('productMinQuantity').value = product.min_stock_level;
            document.getElementById('productUnitPrice').value = product.unit_price;
            document.getElementById('productDescription').value = product.description || '';
            document.getElementById('productModal').classList.remove('hidden');
        }
    }

    function adjustStock(productId) {
        const product = products.find(p => p.id == productId);
        if (product) {
            document.getElementById('stockForm').reset();
            document.getElementById('stockProductId').value = product.id;
            document.getElementById('stockProductName').value = product.name;
            document.getElementById('stockCurrentQuantity').value = product.stock_quantity;
            document.getElementById('stockModal').classList.remove('hidden');
        }
    }

    function deleteProduct(productId) {
        const product = products.find(p => p.id == productId);
        if (product && confirm(`Are you sure you want to delete "${product.name}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_product">
                <input type="hidden" name="product_id" value="${productId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function closeProductModal() {
        document.getElementById('productModal').classList.add('hidden');
    }

    function closeStockModal() {
        document.getElementById('stockModal').classList.add('hidden');
    }

    function toggleSupplierInput() {
        const supplierSelect = document.getElementById('supplier');
        const supplierManualDiv = document.getElementById('supplierManualDiv');
        
        if (supplierSelect.value === 'other') {
            supplierManualDiv.classList.remove('hidden');
        } else {
            supplierManualDiv.classList.add('hidden');
        }
    }
    </script>
</body>
</html>
