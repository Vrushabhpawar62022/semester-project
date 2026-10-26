<?php
$directories = ['admin', 'student'];
$patterns = [
    '/\$<\?=/' => '₹<?= ', // $<?= 
    '/\$-\$<\?=/' => '-₹<?= ', // -$<?=
    "/\-\$\' \. number_format/" => "-₹' . number_format", // -$' . number_format
    "/\'\$\' \. number_format/" => "'₹' . number_format", // '$' . number_format
    '/\(\$\)/' => '(₹)', // ($)
    '/Amount \(\$\)/' => 'Amount (₹)',
    '/\$ \./' => '₹ .', // $ . (e.g. '$ ' . number_format)
    '/>\$([0-9]+)/' => '>₹$1', // >$1000 -> >₹1000
    '/Orig: \$/' => 'Orig: ₹',
    '/Adj: \$/' => 'Adj: ₹',
    '/Max: \$/' => 'Max: ₹',
    '/Amount: \$/' => 'Amount: ₹',
];

foreach ($directories as $dir) {
    $files = glob(__DIR__ . '/' . $dir . '/*.php');
    foreach ($files as $file) {
        $content = file_get_contents($file);
        $modified = false;
        
        foreach ($patterns as $pattern => $replacement) {
            $new_content = preg_replace($pattern, $replacement, $content);
            if ($new_content !== $content) {
                $content = $new_content;
                $modified = true;
            }
        }
        
        // Hardcoded fixes for specific strings
        $content = str_replace("'$'", "'₹'", $content);
        $content = str_replace('"$ "', '"₹ "', $content);
        $content = str_replace('-$', '-₹', $content); // might affect php vars? No, php vars are -$var, wait, -$var is valid!
        // Undo -$var if we broke it
        $content = preg_replace('/-₹([a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)/', '-$$1', $content);
        
        if ($modified || strpos($content, '₹') !== false) {
            file_put_contents($file, $content);
            echo "Updated: $file\n";
        }
    }
}
echo "Currency symbol update complete.\n";
