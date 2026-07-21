<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Verify Your Email</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f9f9f9; padding: 30px;">
    <div style="background: white; padding: 20px; border-radius: 10px; max-width: 500px; margin: auto;">
        <h2>Welcome to Our Platform!</h2>
        <p>Thanks for registering. Please click the button below to verify your email:</p>

        <!-- ✅ Clickable Button -->
        <a href="{{ $verification_url }}" style="background: #007BFF; color: white; padding: 12px 24px; border-radius: 5px; text-decoration: none; display: inline-block;">Verify Email</a>

        <p>If the button doesn't work, copy and paste this URL into your browser:</p>
        <p>{{ $verification_url }}</p>

        <!-- ✅ Clickable Image -->
        <p>
            <a href="{{ $verification_url }}">
                <img src="https://yourdomain.com/images/verify.png" alt="Click to verify" style="width: 200px;">
            </a>
        </p>
    </div>
</body>
</html>
