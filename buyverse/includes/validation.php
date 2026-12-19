<?php
/**
 * Server-Side Input Validation Helpers
 * Matches BuyVerse.lk validation specifications.
 */

declare(strict_types=1);

function validateName(string $value, string $label = 'Full name'): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return $label . ' is required.';
    }
    $len = mb_strlen($trimmed, 'UTF-8');
    if ($len < 3 || $len > 50) {
        return $label . ' must be between 3 and 50 characters.';
    }
    if (!preg_match('/^[A-Za-z]+(?:\s+[A-Za-z]+)*$/', $trimmed)) {
        return $label . ' may only contain letters and spaces (no numbers or special characters).';
    }
    return null;
}

function validateEmailAddress(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Email address is required.';
    }
    if (!filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address (e.g., user@gmail.com).';
    }
    $parts = explode('@', $trimmed);
    $domain = $parts[1] ?? '';
    if (!preg_match('/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $domain) || str_contains($domain, '..')) {
        return 'Email address must have a valid domain name.';
    }
    return null;
}

function validateSriLankanPhone(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Phone number is required.';
    }
    if (!preg_match('/^07\d{8}$/', $trimmed)) {
        return 'Enter a valid 10-digit Sri Lankan mobile number starting with 07 (e.g., 0771234567).';
    }
    return null;
}

function validatePasswordStrength(string $value): ?string
{
    if ($value === '') {
        return 'Password is required.';
    }
    if (strlen($value) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $value)) {
        return 'Password must include at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $value)) {
        return 'Password must include at least one lowercase letter.';
    }
    if (!preg_match('/\d/', $value)) {
        return 'Password must include at least one number.';
    }
    if (!preg_match('/[^A-Za-z\d]/', $value)) {
        return 'Password must include at least one special character.';
    }
    return null;
}

function validatePasswordMatch(string $password, string $confirmPassword): ?string
{
    if ($confirmPassword === '') {
        return 'Please confirm your password.';
    }
    if ($password !== $confirmPassword) {
        return 'Confirm password does not match.';
    }
    return null;
}

function validateAddress(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Delivery address is required.';
    }
    $len = mb_strlen($trimmed, 'UTF-8');
    if ($len < 5 || $len > 255) {
        return 'Address must be between 5 and 255 characters.';
    }
    return null;
}

function validateSubject(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Subject is required.';
    }
    if (mb_strlen($trimmed, 'UTF-8') < 3 || mb_strlen($trimmed, 'UTF-8') > 150) {
        return 'Subject must be between 3 and 150 characters.';
    }
    return null;
}

function validateMessageBody(string $value, int $minLen = 10): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Message is required.';
    }
    if (mb_strlen($trimmed, 'UTF-8') < $minLen) {
        return "Message must be at least {$minLen} characters long.";
    }
    return null;
}

function validateProductFields(array $input, ?array $imageFile = null, bool $imageRequired = true): array
{
    $errors = [];

    $name = trim((string)($input['name'] ?? ''));
    if ($name === '') {
        $errors['name'] = 'Product name is required.';
    } elseif (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 150) {
        $errors['name'] = 'Product name must be between 2 and 150 characters.';
    }

    $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT);
    if ($categoryId === false || $categoryId <= 0) {
        $errors['category_id'] = 'Please select a valid category.';
    }

    $priceRaw = $input['price'] ?? '';
    if ($priceRaw === '' || !is_numeric($priceRaw) || (float)$priceRaw <= 0) {
        $errors['price'] = 'Price must be greater than zero.';
    }

    $offerRaw = trim((string)($input['offer_price'] ?? ''));
    if ($offerRaw !== '') {
        if (!is_numeric($offerRaw) || (float)$offerRaw <= 0) {
            $errors['offer_price'] = 'Offer price must be greater than zero.';
        } elseif (is_numeric($priceRaw) && (float)$offerRaw >= (float)$priceRaw) {
            $errors['offer_price'] = 'Offer price must be lower than regular price.';
        }
    }

    $stockRaw = $input['stock'] ?? '';
    if ($stockRaw === '' || filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int)$stockRaw < 0) {
        $errors['stock'] = 'Stock must be zero or greater.';
    }

    $description = trim((string)($input['description'] ?? ''));
    if ($description === '') {
        $errors['description'] = 'Product description is required.';
    }

    $imageError = validateImageUpload($imageFile, $imageRequired);
    if ($imageError !== null) {
        $errors['image'] = $imageError;
    }

    return $errors;
}

function validateImageUpload(?array $file, bool $required = true): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $required ? 'Product image is required.' : null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return 'Image upload failed. Please try again.';
    }

    $maxBytes = 2 * 1024 * 1024; // 2MB
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return 'Image size must not exceed 2MB.';
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts, true)) {
        return 'Only JPG, JPEG, PNG, and WEBP image files are allowed.';
    }

    $tmpName = $file['tmp_name'] ?? '';
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return 'Invalid uploaded file.';
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpName) : false;
        if ($finfo) {
            finfo_close($finfo);
        }
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!$mime || !in_array($mime, $allowedMimes, true)) {
            return 'Invalid image file format detected.';
        }
    }

    if (@getimagesize($tmpName) === false) {
        return 'Uploaded file is not a valid image.';
    }

    return null;
}

function validateTransactionRef(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Bank transfer reference number is required.';
    }
    $len = mb_strlen($trimmed, 'UTF-8');
    if ($len < 3 || $len > 100) {
        return 'Reference number must be between 3 and 100 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9\-\/_ ]+$/', $trimmed)) {
        return 'Reference number may only contain letters, numbers, spaces, hyphens, and slashes.';
    }
    return null;
}

function validateReceiptUpload(?array $file, bool $required = true): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $required ? 'Payment receipt upload is required for Bank Transfer.' : null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return 'Receipt upload failed. Please try again.';
    }

    $maxBytes = 2 * 1024 * 1024; // 2MB
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return 'Payment receipt size must not exceed 2MB.';
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($ext, $allowedExts, true)) {
        return 'Receipt must be a JPG, JPEG, PNG, WEBP, or PDF file.';
    }

    $tmpName = $file['tmp_name'] ?? '';
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return 'Invalid uploaded receipt file.';
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpName) : false;
        if ($finfo) {
            finfo_close($finfo);
        }
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!$mime || !in_array($mime, $allowedMimes, true)) {
            return 'Invalid receipt file format detected.';
        }
    }

    if ($ext !== 'pdf' && @getimagesize($tmpName) === false) {
        return 'Uploaded receipt image is corrupted or invalid.';
    }

    return null;
}
