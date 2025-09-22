<?php
/**
 * Shared UI Components for all systems
 */
class UIComponents {
    
    public static function getHeader($title, $systemKey = null) {
        $navItems = '';
        if ($systemKey) {
            $navItems = '<a href="http://localhost:8000" class="text-white hover:text-gray-300 transition-colors">
                <i class="bi bi-house-door"></i> Admin Dashboard
            </a>';
        }
        
        return '
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>' . htmlspecialchars($title) . '</title>
            <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
            <style>
                body { font-family: "Inter", sans-serif; }
            </style>
        </head>
        <body class="bg-gray-50 min-h-screen">
            <nav class="bg-blue-600 text-white p-4 shadow-lg">
                <div class="container mx-auto flex justify-between items-center">
                    <h1 class="text-xl font-bold">' . htmlspecialchars($title) . '</h1>
                    <div class="space-x-4">
                        ' . $navItems . '
                    </div>
                </div>
            </nav>
        ';
    }
    
    public static function getFooter() {
        return '
            <footer class="bg-gray-800 text-white p-4 mt-8">
                <div class="container mx-auto text-center">
                    <p>&copy; 2025 Integrated Business Systems. All rights reserved.</p>
                </div>
            </footer>
        </body>
        </html>';
    }
    
    public static function getCard($title, $content, $actions = '') {
        return '
        <div class="bg-white rounded-lg shadow-md p-6 mb-4">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">' . htmlspecialchars($title) . '</h3>
            <div class="text-gray-600 mb-4">' . $content . '</div>
            ' . ($actions ? '<div class="flex space-x-2">' . $actions . '</div>' : '') . '
        </div>';
    }
    
    public static function getButton($text, $href = '#', $type = 'primary', $icon = '') {
        $baseClasses = 'inline-flex items-center px-4 py-2 rounded-md font-medium transition-colors';
        $typeClasses = [
            'primary' => 'bg-blue-600 text-white hover:bg-blue-700',
            'secondary' => 'bg-gray-200 text-gray-800 hover:bg-gray-300',
            'success' => 'bg-green-600 text-white hover:bg-green-700',
            'danger' => 'bg-red-600 text-white hover:bg-red-700',
            'warning' => 'bg-yellow-600 text-white hover:bg-yellow-700'
        ];
        
        $iconHtml = $icon ? '<i class="bi bi-' . $icon . ' mr-2"></i>' : '';
        
        return '<a href="' . htmlspecialchars($href) . '" class="' . $baseClasses . ' ' . $typeClasses[$type] . '">
            ' . $iconHtml . htmlspecialchars($text) . '
        </a>';
    }
    
    public static function getStatusBadge($status, $text = null) {
        $text = $text ?: ucfirst($status);
        $statusClasses = [
            'active' => 'bg-green-100 text-green-800',
            'inactive' => 'bg-red-100 text-red-800',
            'pending' => 'bg-yellow-100 text-yellow-800',
            'completed' => 'bg-blue-100 text-blue-800',
            'up' => 'bg-green-100 text-green-800',
            'down' => 'bg-red-100 text-red-800',
            'maintenance' => 'bg-orange-100 text-orange-800'
        ];
        
        $class = $statusClasses[$status] ?? 'bg-gray-100 text-gray-800';
        
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ' . $class . '">
            ' . htmlspecialchars($text) . '
        </span>';
    }
    
    public static function getTable($headers, $rows, $actions = []) {
        $table = '
        <div class="overflow-x-auto">
            <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                <thead class="bg-gray-50">
                    <tr>';
        
        foreach ($headers as $header) {
            $table .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . 
                     htmlspecialchars($header) . '</th>';
        }
        
        if (!empty($actions)) {
            $table .= '<th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>';
        }
        
        $table .= '</tr></thead><tbody class="divide-y divide-gray-200">';
        
        foreach ($rows as $row) {
            $table .= '<tr class="hover:bg-gray-50">';
            foreach ($row['data'] as $cell) {
                $table .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $cell . '</td>';
            }
            
            if (!empty($actions)) {
                $table .= '<td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">';
                foreach ($actions as $action) {
                    $actionUrl = str_replace('{id}', $row['id'], $action['url']);
                    $table .= '<a href="' . htmlspecialchars($actionUrl) . '" 
                              class="text-' . $action['color'] . '-600 hover:text-' . $action['color'] . '-900 mr-2">
                              <i class="bi bi-' . $action['icon'] . '"></i>
                              </a>';
                }
                $table .= '</td>';
            }
            
            $table .= '</tr>';
        }
        
        $table .= '</tbody></table></div>';
        
        return $table;
    }
}
?>
