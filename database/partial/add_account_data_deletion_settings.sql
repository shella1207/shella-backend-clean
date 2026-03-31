-- Add account deletion and data deletion settings to data_settings table
-- These settings will be used for the Google Play Store compliance pages

INSERT INTO `data_settings` (`key`, `value`, `type`, `created_at`, `updated_at`) VALUES
('account_deletion', '<div class="account-deletion-content">
    <div class="alert alert-warning mb-4">
        <h4><i class="fas fa-exclamation-triangle"></i> Important Notice</h4>
        <p>Deleting your account will permanently remove all your data from our system. This action cannot be undone.</p>
    </div>
    
    <div class="deletion-steps">
        <h3>How to Delete Your Account</h3>
        <ol class="steps-list">
            <li>Open the Shellafood app on your device</li>
            <li>Go to Profile → Settings → Account Settings</li>
            <li>Tap "Delete Account" and follow the confirmation steps</li>
        </ol>
    </div>

    <div class="contact-info mt-4">
        <h3>Need Help?</h3>
        <p>If you need assistance with account deletion, please contact our support team:</p>
        <div class="contact-methods">
            <p><strong>Email:</strong> support@shellafood.com</p>
            <p><strong>Phone:</strong> +1 (555) 123-4567</p>
        </div>
    </div>

    <div class="data-retention mt-4">
        <h3>Data Retention</h3>
        <p>Some data may be retained for legal or regulatory purposes for up to 7 years after account deletion. This includes transaction records and compliance-related information.</p>
    </div>
</div>', 'admin_landing_page', NOW(), NOW()),

('data_deletion', '<div class="data-deletion-content">
    <div class="alert alert-info mb-4">
        <h4><i class="fas fa-info-circle"></i> Data Deletion Information</h4>
        <p>You have the right to request deletion of your personal data. We will process your request within 30 days.</p>
    </div>
    
    <div class="deletion-process">
        <h3>Data Deletion Process</h3>
        <ol class="steps-list">
            <li>Submit a data deletion request via email or phone</li>
            <li>Verify your identity for security purposes</li>
            <li>We will review and process your request</li>
            <li>You will receive confirmation once data is deleted</li>
        </ol>
    </div>

    <div class="data-types mt-4">
        <h3>Types of Data We Delete</h3>
        <ul class="data-list">
            <li>Personal information (name, email, phone)</li>
            <li>Order history and preferences</li>
            <li>Payment information (securely removed)</li>
            <li>Location data and usage analytics</li>
            <li>App usage data and preferences</li>
        </ul>
    </div>

    <div class="contact-info mt-4">
        <h3>Request Data Deletion</h3>
        <p>To request deletion of your data, please contact our privacy team:</p>
        <div class="contact-methods">
            <p><strong>Email:</strong> privacy@shellafood.com</p>
            <p><strong>Phone:</strong> +1 (555) 123-4567</p>
            <p><strong>Response Time:</strong> Within 30 days</p>
        </div>
    </div>

    <div class="legal-info mt-4">
        <h3>Your Legal Rights</h3>
        <p>Under GDPR and other privacy laws, you have the right to request deletion of your personal data. We are committed to protecting your privacy and will process all requests in accordance with applicable laws.</p>
        <p>You also have the right to data portability - we can provide your data in a machine-readable format upon request.</p>
    </div>
</div>', 'admin_landing_page', NOW(), NOW());
