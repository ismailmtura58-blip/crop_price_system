<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Umabao wa Matangazo - Mpango</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2c7da0 0%, #1f5068 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header i {
            font-size: 60px;
            color: #2c7da0;
            margin-bottom: 16px;
            display: inline-block;
        }

        h1 {
            color: #2d3436;
            margin-bottom: 8px;
            font-size: 28px;
        }

        .subtitle {
            color: #7f8c8d;
            font-size: 14px;
        }

        .steps {
            margin: 30px 0;
        }

        .step {
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            border-left: 4px solid #2c7da0;
        }

        .step-number {
            display: inline-block;
            width: 32px;
            height: 32px;
            background: #2c7da0;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 32px;
            font-weight: bold;
            margin-right: 12px;
        }

        .step-title {
            color: #2d3436;
            font-weight: 600;
            margin-bottom: 6px;
            display: inline-block;
        }

        .step-description {
            color: #7f8c8d;
            font-size: 13px;
            margin-left: 44px;
        }

        .buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 30px;
        }

        button {
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-setup {
            background: linear-gradient(135deg, #2c7da0, #1f5068);
            color: white;
            grid-column: 1 / -1;
        }

        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(44, 125, 160, 0.3);
        }

        .btn-skip {
            background: #e0e0e0;
            color: #2d3436;
        }

        .btn-skip:hover {
            background: #d0d0d0;
        }

        .btn-dashboard {
            background: #2ecc71;
            color: white;
        }

        .btn-dashboard:hover {
            background: #27ae60;
        }

        .info-box {
            background: #e3f2fd;
            border: 1px solid #2c7da0;
            border-radius: 8px;
            padding: 16px;
            margin-top: 20px;
            color: #1f5068;
            font-size: 13px;
            line-height: 1.6;
        }

        .loading {
            text-align: center;
            padding: 40px 20px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #2c7da0;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 16px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .success-message {
            color: #2ecc71;
            margin: 16px 0;
            display: none;
        }

        .error-message {
            color: #e74c3c;
            margin: 16px 0;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <i class="ri-megaphone-line"></i>
            <h1>Umabao wa Matangazo</h1>
            <p class="subtitle">Mfumo wa Bei ya Mahindi</p>
        </div>

        <div id="welcomeContent">
            <div class="steps">
                <div class="step">
                    <span class="step-number">1</span>
                    <span class="step-title">Tengeneza Database</span>
                    <div class="step-description">Unda jedwali za mahindi, bei, na mahali</div>
                </div>
                <div class="step">
                    <span class="step-number">2</span>
                    <span class="step-title">Ongeza Mahindi</span>
                    <div class="step-description">Ongeza mahindi katika mfumo (mahindi, mpunga, maharage, n.k.)</div>
                </div>
                <div class="step">
                    <span class="step-number">3</span>
                    <span class="step-title">Ongeza Bei</span>
                    <div class="step-description">Ongeza bei za mahindi katika maeneo mbalimbali</div>
                </div>
                <div class="step">
                    <span class="step-number">4</span>
                    <span class="step-title">Tumia Mfumo</span>
                    <div class="step-description">Weza kuhesabu bei ya mahindi kwa haraka</div>
                </div>
            </div>

            <div class="info-box">
                <i class="ri-information-line"></i> Mfumo utatengeneza jedwali za mahindi, mapweza, na bei. Tafadhali hakikisha kuwa una leseni ya kuandika katika database.
            </div>

            <div id="setupMessage"></div>
            <div id="successMessage" class="success-message"></div>
            <div id="errorMessage" class="error-message"></div>

            <div class="buttons">
                <button class="btn-setup" onclick="setupDatabase()">
                    <i class="ri-tools-line"></i> Tengeneza Database
                </button>
                <button class="btn-skip" onclick="skipSetup()">
                    <i class="ri-close-line"></i> Ruka
                </button>
                <button class="btn-dashboard" onclick="goDashboard()" style="grid-column: 1 / -1;">
                    <i class="ri-arrow-right-line"></i> Nenda kwenye Dashboard
                </button>
            </div>
        </div>

        <div id="loadingContent" class="loading" style="display: none;">
            <div class="spinner"></div>
            <p>Inaandaa mfumo... Tafadhali subiri</p>
        </div>
    </div>

    <script>
        function setupDatabase() {
            const welcomeContent = document.getElementById('welcomeContent');
            const loadingContent = document.getElementById('loadingContent');
            const setupMessage = document.getElementById('setupMessage');
            
            welcomeContent.style.display = 'none';
            loadingContent.style.display = 'block';
            
            // Call setup_database.php
            fetch('setup_database.php')
                .then(response => response.text())
                .then(data => {
                    loadingContent.style.display = 'none';
                    
                    // Show success message
                    const successDiv = document.createElement('div');
                    successDiv.className = 'success-message';
                    successDiv.style.display = 'block';
                    successDiv.innerHTML = '<i class="ri-check-double-line"></i> Database imejengwa kwa mafanikiio! Unaweza sasa kuanza kutumia mfumo.';
                    
                    welcomeContent.style.display = 'block';
                    setupMessage.innerHTML = successDiv.innerHTML;
                    setupMessage.style.color = '#2ecc71';
                    setupMessage.style.marginTop = '16px';
                    
                    // Hide setup button
                    const buttons = document.querySelectorAll('button');
                    buttons.forEach(btn => {
                        if (btn.textContent.includes('Tengeneza')) {
                            btn.style.display = 'none';
                        }
                    });
                })
                .catch(error => {
                    loadingContent.style.display = 'none';
                    welcomeContent.style.display = 'block';
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'error-message';
                    errorDiv.style.display = 'block';
                    errorDiv.innerHTML = '<i class="ri-alert-line"></i> Kosa: ' + error.message;
                    setupMessage.appendChild(errorDiv);
                });
        }

        function skipSetup() {
            document.getElementById('welcomeContent').innerHTML = '<p style="text-align: center; color: #7f8c8d;">Umeskipa mpango wa kuandaa. Unaweza kuandaa database baadaye kwa kutumia <code>setup_database.php</code>.</p><div class="buttons"><button class="btn-dashboard" onclick="goDashboard()" style="grid-column: 1 / -1;"><i class="ri-arrow-right-line"></i> Nenda kwenye Dashboard</button></div>';
        }

        function goDashboard() {
            window.location.href = 'dashboard.php';
        }

        // Check if already set up
        window.addEventListener('load', function() {
            // You could add a check here to see if setup is already done
            // For now, always show the setup screen
        });
    </script>
</body>
</html>
