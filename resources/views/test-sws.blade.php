<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SWS Test Page</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .section { margin-bottom: 30px; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        textarea, input { width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ccc; border-radius: 4px; font-family: monospace; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
        button:disabled { background: #6c757d; }
        .result { background: #f8f9fa; padding: 15px; border-radius: 4px; margin-top: 10px; white-space: pre-wrap; font-family: monospace; font-size: 12px; }
        .success { color: #155724; background: #d4edda; border: 1px solid #c3e6cb; }
        .error { color: #721c24; background: #f8d7da; border: 1px solid #f5c6cb; }
        .info { color: #004085; background: #cce7ff; border: 1px solid #b3d7ff; }
        .debug { font-size: 10px; color: #666; background: #f8f9fa; padding: 10px; border-radius: 3px; margin: 5px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 SWS Integration Test</h1>
        
        <!-- Environment Info -->
        <div class="section">
            <h2>Environment Configuration</h2>
            <div>
                <strong>Project ID:</strong> {{ $envInfo['project_id'] }}<br>
                <strong>Base URL:</strong> {{ $envInfo['base_url'] }}<br>
                <strong>Key Configured:</strong> {{ $envInfo['key_configured'] ? '✅ Yes' : '❌ No' }}<br>
                <strong>IV Configured:</strong> {{ $envInfo['iv_configured'] ? '✅ Yes' : '❌ No' }}
                <!-- Add this to the Environment Configuration section -->
<div class="debug">
    <strong>SSL Note:</strong> SSL verification is disabled for development. 
    For production, install proper CA certificates.
</div>
            </div>
        </div>

        <!-- Decryption Test -->
        <div class="section">
            <h2>1. Test Decryption</h2>
            <textarea id="cipherText" rows="4">CRZPlgsdLCEImQZ%2FyshDyTX3ltzWDweEfzN4raEslr350Lh3%2BTcjaWxOwOtClp0ey9Ij%2FpOhVlnwr2BCXnFl9NxdEkfukJJbnncH0m4%2Fws8pCpZROsuCrW%2BeXSrG%2BuxxObqtfzGsOg%2FWFsOKFHkhCw%3D%3D</textarea>
            <br>
            <button onclick="testDecryption()">Test Decryption</button>
            <button onclick="testDecryptionWithDebug()">Test with Debug</button>
            <div id="decryptionResult" class="result" style="display: none;"></div>
        </div>

        <!-- API Test -->
        <div class="section">
            <h2>2. Test API Call</h2>
            <input type="text" id="swsAuthToken" placeholder="Auth token will auto-fill after decryption" style="width: 100%;">
            <br>
            <button onclick="testApiCall()">Test API Call</button>
            <div id="apiResult" class="result" style="display: none;"></div>
        </div>
    </div>

    <script>
        async function testDecryption() {
            await performDecryption(false);
        }

        async function testDecryptionWithDebug() {
            await performDecryption(true);
        }

        async function performDecryption(showDebug) {
            const cipherText = document.getElementById('cipherText').value;
            const resultDiv = document.getElementById('decryptionResult');
            const button = event.target;

            button.disabled = true;
            button.textContent = 'Decrypting...';
            resultDiv.style.display = 'block';
            resultDiv.textContent = 'Decrypting...';
            resultDiv.className = 'result';

            try {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('action', 'decrypt');
                formData.append('cipherText', cipherText);

                console.log('Sending decryption request...');
                const response = await fetch('{{ route("test.sws.handle") }}', {
                    method: 'POST',
                    body: formData
                });

                console.log('Response received:', response.status);
                const responseText = await response.text();
                console.log('Raw response:', responseText);

                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    throw new Error('Invalid JSON response: ' + responseText.substring(0, 200));
                }

                console.log('Parsed data:', data);

                if (data.success && data.decrypted && data.decrypted.length > 0) {
                    let output = '';
                    let foundValidToken = false;
                    
                    if (showDebug) {
                        output += `🔧 DEBUG INFO:\n`;
                        output += `Response OK: ${response.ok}\n`;
                        output += `Status: ${response.status}\n`;
                        output += `Success: ${data.success}\n`;
                        output += `Results count: ${data.decrypted.length}\n\n`;
                    }
                    
                    data.decrypted.forEach((result, index) => {
                        output += `🎉 DECRYPTION SUCCESS #${index + 1}\n`;
                        output += `Method: ${result.option}\n\n`;
                        output += `📄 Decrypted Text:\n"${result.decrypted}"\n\n`;
                        output += `📊 Details:\n`;
                        output += `• Clean length: ${result.length} characters\n`;
                        output += `• Raw length: ${result.raw_length} characters\n`;
                        
                        if (showDebug) {
                            output += `• Hex (first 100 chars): ${result.hex.substring(0, 100)}...\n`;
                        }
                        output += `\n`;
                        
                        // Check if it contains the expected format
                        if (result.decrypted.includes('#')) {
                            const parts = result.decrypted.split('#');
                            if (parts.length >= 3) {
                                output += `🔑 TOKEN PARTS IDENTIFIED:\n`;
                                output += `• Service ID: ${parts[0]}\n`;
                                output += `• Application ID: ${parts[1]}\n`;
                                output += `• Auth Token: ${parts[2]}\n\n`;
                                
                                // Auto-fill the auth token for API test
                                document.getElementById('swsAuthToken').value = parts[2];
                                foundValidToken = true;
                                
                                output += `✅ Auth token auto-filled for API test!\n`;
                            }
                        }
                        
                        output += `────────────────────────\n\n`;
                    });
                    
                    if (!foundValidToken) {
                        output += '⚠️ Decryption worked but no token format recognized.\n';
                        output += 'Expected format: service_id#application_id#auth_token\n';
                    }
                    
                    resultDiv.textContent = output;
                    resultDiv.classList.add('success');
                } else {
                    let errorMsg = '❌ No successful decryption\n';
                    if (data.error) errorMsg += `Error: ${data.error}\n`;
                    if (data.decrypted) errorMsg += `Data: ${JSON.stringify(data.decrypted, null, 2)}`;
                    
                    resultDiv.textContent = errorMsg;
                    resultDiv.classList.add('error');
                }
            } catch (error) {
                console.error('Decryption error:', error);
                resultDiv.textContent = '❌ Error: ' + error.message;
                resultDiv.classList.add('error');
            } finally {
                button.disabled = false;
                button.textContent = event.target.textContent.includes('Debug') ? 'Test with Debug' : 'Test Decryption';
            }
        }

        async function testApiCall() {
            const authToken = document.getElementById('swsAuthToken').value;
            const resultDiv = document.getElementById('apiResult');
            const button = event.target;

            if (!authToken) {
                resultDiv.style.display = 'block';
                resultDiv.textContent = '❌ Please decrypt first to get an auth token';
                resultDiv.classList.add('error');
                return;
            }

            button.disabled = true;
            button.textContent = 'Calling API...';
            resultDiv.style.display = 'block';
            resultDiv.textContent = 'Calling SWS API...';
            resultDiv.className = 'result';

            try {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('action', 'api');
                formData.append('swsAuthToken', authToken);

                const response = await fetch('{{ route("test.sws.handle") }}', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                let output = `📡 API CALL RESULTS:\n\n`;
                output += `Status: ${data.success ? '✅ SUCCESS' : '❌ FAILED'}\n`;
                output += `HTTP Status: ${data.http_status || 'N/A'}\n\n`;
                
                if (data.success) {
                    output += `📋 RESPONSE DATA:\n${JSON.stringify(data.json, null, 2)}`;
                    resultDiv.classList.add('success');
                } else {
                    output += `❌ ERROR: ${data.error || 'Unknown error'}\n\n`;
                    output += `📄 RAW RESPONSE:\n${data.body || 'No response body'}`;
                    resultDiv.classList.add('error');
                }
                
                resultDiv.textContent = output;
            } catch (error) {
                resultDiv.textContent = '❌ Network Error: ' + error.message;
                resultDiv.classList.add('error');
            } finally {
                button.disabled = false;
                button.textContent = 'Test API Call';
            }
        }

        // Auto-run decryption when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded, ready for testing...');
        });
    </script>
</body>
</html>