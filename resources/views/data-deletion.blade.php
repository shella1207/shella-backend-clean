<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Data Deletion Request - Shellafood</title>
    <link rel="icon" href="/public/img/logo (1).png" type="image/*">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-SgOJa3DmI69IUzQ2PVdRZhwQ+dy64/BUtbMJw1MZ8t5HZApcHrRKUc4W0kG879m7" crossorigin="anonymous">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #04B061;
            --secondary-color: #22FF98;
            --info-color: #17a2b8;
            --dark-color: #212529;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, var(--info-color) 0%, var(--primary-color) 100%);
            color: white;
            padding: 2rem 0;
            text-align: center;
            box-shadow: 0 4px 20px rgba(23, 162, 184, 0.3);
        }
        
        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .main-container {
            max-width: 800px;
            margin: -50px auto 0;
            position: relative;
            z-index: 10;
        }
        
        .deletion-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: none;
        }
        
        .info-section {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            border-left: 5px solid var(--info-color);
            padding: 2rem;
            margin: 0;
        }
        
        .process-section {
            padding: 2rem;
        }
        
        .process-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--light-bg);
            border-radius: 10px;
            border-left: 4px solid var(--info-color);
        }
        
        .process-number {
            background: var(--info-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        .contact-section {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            padding: 2rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--info-color) 0%, var(--primary-color) 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .footer {
            background: var(--dark-color);
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-database"></i> Data Deletion Request</h1>
            <p>Request deletion of your personal data</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-container">
        <div class="card deletion-card">
            <!-- Info Section -->
            <div class="info-section">
                <h3><i class="fas fa-info-circle"></i> Data Deletion Information</h3>
                <p class="mb-0">You have the right to request deletion of your personal data. We will process your request within 30 days and provide confirmation once completed.</p>
            </div>

            <!-- Process Section -->
            <div class="process-section">
                <h4 class="mb-4"><i class="fas fa-cogs"></i> Data Deletion Process</h4>
                
                <div class="process-item">
                    <div class="process-number">1</div>
                    <div class="process-content">
                        <h5>Submit Request</h5>
                        <p>Contact our privacy team via email or phone with your deletion request</p>
                    </div>
                </div>
                
                <div class="process-item">
                    <div class="process-number">2</div>
                    <div class="process-content">
                        <h5>Identity Verification</h5>
                        <p>We will verify your identity for security purposes</p>
                    </div>
                </div>
                
                <div class="process-item">
                    <div class="process-number">3</div>
                    <div class="process-content">
                        <h5>Review & Process</h5>
                        <p>We will review and process your request within 30 days</p>
                    </div>
                </div>
                
                <div class="process-item">
                    <div class="process-number">4</div>
                    <div class="process-content">
                        <h5>Confirmation</h5>
                        <p>You will receive confirmation once your data is deleted</p>
                    </div>
                </div>
            </div>

            <!-- Contact Section -->
            <div class="contact-section">
                <h4 class="mb-4"><i class="fas fa-envelope"></i> Request Data Deletion</h4>
                <p class="mb-4">To request deletion of your data, please contact our privacy team:</p>
                
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <strong>Email:</strong> privacy@shellafood.com
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <div>
                        <strong>Phone:</strong> +966 50 123 4567
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <strong>Response Time:</strong> Within 30 days
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="mailto:privacy@shellafood.com?subject=Data Deletion Request" class="btn btn-primary-custom">
                        <i class="fas fa-envelope"></i> Email Request
                    </a>
                </div>
            </div>

            <!-- Legal Section -->
            <div class="legal-section" style="background: #f8f9fa; padding: 2rem; border-top: 1px solid #e0e0e0;">
                <h4><i class="fas fa-gavel"></i> Your Legal Rights</h4>
                <p>Under GDPR, CCPA, and other privacy laws, you have the right to request deletion of your personal data. We are committed to protecting your privacy and will process all requests in accordance with applicable laws.</p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div class="container">
            <div class="logo" style="font-size: 1.5rem; font-weight: 700; color: var(--secondary-color); margin-bottom: 1rem;">Shellafood</div>
            <p>&copy; {{ date('Y') }} Shellafood. All rights reserved.</p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js" integrity="sha384-k6d4wzSIapyDyv1kpU366/PK5hCdSbCRGRCMv+eplOQJWyd1fbcAu9OCUj5zNLiq" crossorigin="anonymous"></script>
</body>
</html>