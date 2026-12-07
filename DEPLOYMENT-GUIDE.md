# 🚀 Deployment Guide

## Pre-Deployment Checklist

### 1. Environment Setup
```php
// config/app.php
define('APP_ENV', 'production');
define('APP_DEBUG', false);
```

### 2. Apache URL Rewriting

Enable `mod_rewrite` and allow `.htaccess` overrides for the project directory. Deploy the active `.htaccess` file (not only `.htaccess.txt`) so PHP routes redirect to clean URLs and continue to resolve internally. If the application is hosted at a path other than `/work-portal`, update `RewriteBase`, the canonical redirect target, and `BASE_URL` together.