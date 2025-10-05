<?php
// Simple form test to check if POST is working
if ($_POST) {
    echo "<h2>Form submitted successfully!</h2>";
    echo "<h3>POST data received:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
} else {
    echo "<h2>No POST data received</h2>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Form Test</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h1>Test Form Submission</h1>
                
                <form method="POST" class="mt-4">
                    <input type="hidden" name="plan" value="basic">
                    
                    <div class="mb-3">
                        <label class="form-label">Company Name *</label>
                        <input type="text" class="form-control" name="company_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Subdomain *</label>
                        <input type="text" class="form-control" name="subdomain" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Admin Name *</label>
                        <input type="text" class="form-control" name="admin_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Admin Email *</label>
                        <input type="email" class="form-control" name="admin_email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="admin_password" minlength="8" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the terms *
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        Test Submit Button
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>