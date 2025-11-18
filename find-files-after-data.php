<?php
function findRecentFiles($searchPath = '.', $days = 30) {
    $targetTime = strtotime("-$days days");
    $files = [];
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($searchPath),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $fileTime = $file->getMTime();
            if ($fileTime > $targetTime) {
                $files[] = [
                    'name' => $file->getFilename(),
                    'path' => $file->getPathname(),
                    'modified' => date('d.m.Y H:i', $fileTime),
                    'size' => formatFileSize($file->getSize())
                ];
            }
        }
    }
    
    // Сортируем по дате изменения (новые сверху)
    usort($files, function($a, $b) {
        return strtotime($b['modified']) - strtotime($a['modified']);
    });
    
    return $files;
}

function formatFileSize($size) {
    $units = ['Б', 'КБ', 'МБ', 'ГБ'];
    $unitIndex = 0;
    
    while ($size >= 1024 && $unitIndex < count($units) - 1) {
        $size /= 1024;
        $unitIndex++;
    }
    
    return round($size, 2) . ' ' . $units[$unitIndex];
}

// Основной код
$searchDirectory = isset($_GET['dir']) ? $_GET['dir'] : '.';
$targetDate = isset($_GET['date']) ? $_GET['date'] : '2025-05-01';

try {
    $files = findRecentFiles($searchDirectory, (strtotime('today') - strtotime($targetDate)) / (60 * 60 * 24));
    
    echo "<h2>Файлы новее $targetDate</h2>";
    echo "<p>Директория поиска: " . realpath($searchDirectory) . "</p>";
    
    if (empty($files)) {
        echo "<p>Файлы не найдены</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Файл</th><th>Путь</th><th>Изменен</th><th>Размер</th></tr>";
        
        foreach ($files as $file) {
            echo "<tr>";
            echo "<td>{$file['name']}</td>";
            echo "<td>{$file['path']}</td>";
            echo "<td>{$file['modified']}</td>";
            echo "<td>{$file['size']}</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage();
}
?>