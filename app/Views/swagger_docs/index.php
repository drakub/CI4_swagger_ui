<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>API Documentation</title>
    <link rel="stylesheet" href="<?= base_url('swagger/swagger-ui.css') ?>" />
</head>
<body>
<div id="swagger-ui"></div>

<!-- Scripts must load BEFORE the initialization script -->
<script src="<?= base_url('swagger/swagger-ui-bundle.js') ?>"></script>
<script src="<?= base_url('swagger/swagger-ui-standalone-preset.js') ?>"></script>

<script>
    window.onload = function() {
        const ui = SwaggerUIBundle({
            url: "<?= base_url('index.php/swagger/generate') ?>",
            dom_id: '#swagger-ui',
            deepLinking: true,
            presets: [
                SwaggerUIBundle.presets.apis,
                SwaggerUIStandalonePreset
            ],
            plugins: [
                SwaggerUIBundle.plugins.DownloadUrl
            ],
            layout: "StandaloneLayout",
        });
    };
</script>
</body>
</html>
