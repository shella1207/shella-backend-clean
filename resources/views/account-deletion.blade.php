<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Account Deletion - Shellafood</title>
    <link rel="icon" href="/public/img/logo (1).png" type="image/*">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-SgOJa3DmI69IUzQ2PVdRZhwQ+dy64/BUtbMJw1MZ8t5HZApcHrRKUc4W0kG879m7" crossorigin="anonymous">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #04B061;
            --secondary-color: #22FF98;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --dark-color: #212529;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            text-align: center;
            box-shadow: 0 4px 20px rgba(4, 176, 97, 0.3);
        }
        
        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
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
        
        .warning-section {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left: 5px solid var(--warning-color);
            padding: 2rem;
            margin: 0;
        }
        
        .warning-section h3 {
            color: #856404;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .warning-section .icon {
            font-size: 2rem;
            color: var(--warning-color);
            margin-right: 1rem;
        }
        
        .steps-section {
            padding: 2rem;
        }
        
        .step-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--light-bg);
            border-radius: 10px;
            border-left: 4px solid var(--primary-color);
        }
        
        .step-number {
            background: var(--primary-color);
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
        
        .step-content h5 {
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .step-content p {
            color: #6c757d;
            margin: 0;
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
        
        .contact-item .icon {
            color: var(--primary-color);
            font-size: 1.2rem;
            margin-right: 1rem;
            width: 20px;
        }
        
        .legal-section {
            background: #f8f9fa;
            padding: 2rem;
            border-top: 1px solid #e0e0e0;
        }
        
        .legal-section h4 {
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .legal-section p {
            color: #6c757d;
            line-height: 1.6;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(4, 176, 97, 0.3);
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(4, 176, 97, 0.4);
            color: white;
        }
        
        .footer {
            background: var(--dark-color);
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        
        .footer .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            
            .main-container {
                margin: -30px auto 0;
                padding: 0 1rem;
            }
            
            .step-item {
                flex-direction: column;
                text-align: center;
            }
            
            .step-number {
                margin: 0 auto 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-user-times"></i> Account Deletion</h1>
            <p>Manage your account deletion request</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-container">
        <div class="card deletion-card">
            <!-- Warning Section -->
            <div class="warning-section">
                <h3><i class="fas fa-exclamation-triangle icon"></i> Important Notice</h3>
                <p class="mb-0">Deleting your account will permanently remove all your data from our system. This action cannot be undone. Please read the following information carefully before proceeding.</p>
            </div>

            <!-- Steps Section -->
            <div class="steps-section">
                <h4 class="mb-4"><i class="fas fa-list-ol"></i> How to Delete Your Account</h4>
                
                <div class="step-item">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h5>Open the Shellafood App</h5>
                        <p>Launch the Shellafood mobile application on your device</p>
                    </div>
                </div>
                
                <div class="step-item">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h5>Navigate to Settings</h5>
                        <p>Go to Profile → Settings → Account Settings</p>
                    </div>
                </div>
                
                <div class="step-item">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h5>Delete Account</h5>
                        <p>Tap "Delete Account" and follow the confirmation steps</p>
                    </div>
                </div>
                
                <div class="step-item">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <h5>Confirmation</h5>
                        <p>You will receive an email confirmation once the deletion is complete</p>
                    </div>
                </div>
            </div>

            <!-- Contact Section -->
            <div class="contact-section">
                <h4 class="mb-4"><i class="fas fa-headset"></i> Need Help?</h4>
                <p class="mb-4">If you need assistance with account deletion, please contact our support team:</p>
                
                <div class="contact-item">
                    <i class="fas fa-envelope icon"></i>
                    <div>
                        <strong>Email:</strong> support@shellafood.com
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-phone icon"></i>
                    <div>
                        <strong>Phone:</strong> +966 50 123 4567
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-clock icon"></i>
                    <div>
                        <strong>Response Time:</strong> Within 24 hours
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="mailto:support@shellafood.com" class="btn btn-primary-custom">
                        <i class="fas fa-envelope"></i> Contact Support
                    </a>
                </div>
            </div>

            <!-- Legal Section -->
            <div class="legal-section">
                <h4><i class="fas fa-gavel"></i> Data Retention Policy</h4>
                <p>Some data may be retained for legal or regulatory purposes for up to 7 years after account deletion. This includes:</p>
                <ul class="mb-4">
                    <li>Transaction records for financial compliance</li>
                    <li>Order history for tax purposes</li>
                    <li>Communication logs for dispute resolution</li>
                    <li>Account activity for security purposes</li>
                </ul>
                
                <h4><i class="fas fa-shield-alt"></i> Your Rights</h4>
                <p>Under applicable privacy laws, you have the right to:</p>
                <ul>
                    <li>Request deletion of your personal data</li>
                    <li>Receive a copy of your data before deletion</li>
                    <li>Object to certain data processing activities</li>
                    <li>Lodge a complaint with supervisory authorities</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div class="container">
            <div class="logo">Shellafood</div>
            <p>&copy; {{ date('Y') }} Shellafood. All rights reserved.</p>
            <p><a href="/privacy-policy" style="color: var(--secondary-color);">Privacy Policy</a> | <a href="/terms-and-conditions" style="color: var(--secondary-color);">Terms & Conditions</a></p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js" integrity="sha384-k6d4wzSIapyDyv1kpU366/PK5hCdSbCRGRCMv+eplOQJWyd1fbcAu9OCUj5zNLiq" crossorigin="anonymous"></script>
</body>
</html>