<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SWS Complete API Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-4">
    <div class="max-w-6xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6 text-center">🔐 SWS Delhi - Complete API Test Suite</h1>
        
        <!-- Environment Info -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Environment Configuration</h2>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><strong>Project ID:</strong> {{ $envInfo['project_id'] }}</div>
                <div><strong>Base URL:</strong> {{ $envInfo['base_url'] }}</div>
                <div><strong>Key Configured:</strong> <span class="{{ $envInfo['key_configured'] ? 'text-green-600' : 'text-red-600' }}">{{ $envInfo['key_configured'] ? '✅ Yes' : '❌ No' }}</span></div>
                <div><strong>IV Configured:</strong> <span class="{{ $envInfo['iv_configured'] ? 'text-green-600' : 'text-red-600' }}">{{ $envInfo['iv_configured'] ? '✅ Yes' : '❌ No' }}</span></div>
            </div>
            <div class="mt-4 p-3 bg-yellow-50 rounded text-sm">
                <strong>Note:</strong> SSL verification is disabled for development testing.
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left Column -->
            <div class="space-y-6">
                <!-- Token Decryption -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">1. Token Decryption</h2>
                    <textarea id="cipherText" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm">CRZPlgsdLCEImQZ%2FyshDyTX3ltzWDweEfzN4raEslr350Lh3%2BTcjaWxOwOtClp0ey9Ij%2FpOhVlnwr2BCXnFl9NxdEkfukJJbnncH0m4%2Fws8pCpZROsuCrW%2BeXSrG%2BuxxObqtfzGsOg%2FWFsOKFHkhCw%3D%3D</textarea>
                    <button onclick="testDecryption()" class="mt-2 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Test Decryption
                    </button>
                    <div id="decryptionResult" class="mt-4 p-4 bg-gray-50 rounded-md hidden font-mono text-sm"></div>
                </div>

                <!-- SWS Profile API -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">2. Get SWS Profile</h2>
                    <input type="text" id="swsAuthToken" placeholder="Auth token from decryption" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm mb-2">
                    <button onclick="testApiCall('getswsprofile')" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                        Get Profile
                    </button>
                    <div id="profileResult" class="mt-4 p-4 bg-gray-50 rounded-md hidden font-mono text-sm"></div>
                </div>

                <!-- Application Details -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">3. Get Application Details</h2>
                    <input type="text" id="authToken" placeholder="Auth Token (from profile)" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm mb-2">
                    <input type="text" id="applicationNumber" placeholder="Application Number (from decryption)" value="112510230236585" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm mb-2">
                    <button onclick="testApiCall('getapplicationdetail')" class="px-4 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500">
                        Get Application Details
                    </button>
                    <div id="appDetailResult" class="mt-4 p-4 bg-gray-50 rounded-md hidden font-mono text-sm"></div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
                <!-- Repository APIs -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">4. User Repository</h2>
                    <input type="text" id="repoAuthToken" placeholder="Auth Token" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm mb-2">
                    <div class="flex space-x-2 mb-2">
                        <button onclick="testApiCall('listuserrepo', '1')" class="px-3 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            User Docs
                        </button>
                        <button onclick="testApiCall('listuserrepo', '2')" class="px-3 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            Certificates
                        </button>
                        <button onclick="testApiCall('listuserrepo')" class="px-3 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                            All Docs
                        </button>
                    </div>
                    <div id="repoResult" class="mt-4 p-4 bg-gray-50 rounded-md hidden font-mono text-sm"></div>
                </div>

                <!-- Reference Data APIs -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">5. Reference Data</h2>
                    <div class="flex space-x-2 mb-4">
                        <button onclick="testApiCall('getdistricts')" class="px-4 py-2 bg-teal-600 text-white rounded-md hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
                            Get Districts
                        </button>
                        <button onclick="testApiCall('getstatuscodelist')" class="px-4 py-2 bg-teal-600 text-white rounded-md hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
                            Get Status Codes
                        </button>
                    </div>
                    <div id="refDataResult" class="mt-4 p-4 bg-gray-50 rounded-md hidden font-mono text-sm"></div>
                </div>

                <!-- Status Update -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">6. Update Application Status</h2>
                    <div class="space-y-2 text-sm">
                        <input type="text" id="statusAppNo" placeholder="SWS Application No" class="w-full px-3 py-2 border border-gray-300 rounded-md font-mono" value="112510230236585">
                        <input type="text" id="statusProjectAppNo" placeholder="Your Application No" class="w-full px-3 py-2 border border-gray-300 rounded-md font-mono" value="TEST-001">
                        <select id="statusCode" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="1">Under Process</option>
                            <option value="2">Application Accepted</option>
                            <option value="3">Objection Raised</option>
                            <option value="5">Approved</option>
                            <option value="6">Rejected</option>
                        </select>
                    </div>
                    <button onclick="testApiCall('updatestatus')" class="mt-2 px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                        Update Status
                    </button>
                    <div id="statusResult" class="mt-4 p-4 bg-gray-50 rounded-md hidden font-mono text-sm"></div>
                </div>

                <!-- Quick Test All -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">7. Quick Test Suite</h2>
                    <button onclick="runCompleteTestSuite()" class="w-full px-4 py-3 bg-orange-600 text-white rounded-md hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 font-semibold">
                        🚀 Run Complete Test Suite
                    </button>
                    <p class="text-sm text-gray-600 mt-2">This will test all APIs in sequence</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentAuthToken = '';
        let currentAppNumber = '112510230236585';

        // Test decryption
        async function testDecryption() {
            const cipherText = document.getElementById('cipherText').value;
            const resultDiv = document.getElementById('decryptionResult');
            const button = event.target;

            button.disabled = true;
            button.textContent = 'Decrypting...';
            resultDiv.style.display = 'block';
            resultDiv.textContent = 'Decrypting...';
            resultDiv.className = 'result bg-yellow-50';

            try {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('action', 'decrypt');
                formData.append('cipherText', cipherText);

                const response = await fetch('{{ route("test.sws.handle") }}', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                if (data.success && data.decrypted && data.decrypted.length > 0) {
                    let output = '🎉 DECRYPTION SUCCESS!\n\n';
                    let foundValidToken = false;
                    
                    data.decrypted.forEach(result => {
                        if (result.decrypted.includes('#')) {
                            const parts = result.decrypted.split('#');
                            if (parts.length >= 3) {
                                output += `🔑 TOKEN PARTS:\n`;
                                output += `Service ID: ${parts[0]}\n`;
                                output += `Application ID: ${parts[1]}\n`;
                                output += `Auth Token: ${parts[2]}\n\n`;
                                
                                // Store for other tests
                                currentAuthToken = parts[2];
                                currentAppNumber = parts[1];
                                
                                // Auto-fill fields
                                document.getElementById('swsAuthToken').value = parts[2];
                                document.getElementById('authToken').value = parts[2];
                                document.getElementById('repoAuthToken').value = parts[2];
                                document.getElementById('applicationNumber').value = parts[1];
                                document.getElementById('statusAppNo').value = parts[1];
                                
                                foundValidToken = true;
                            }
                        }
                    });
                    
                    if (foundValidToken) {
                        output += '✅ Tokens auto-filled for all tests!';
                        resultDiv.className = 'result bg-green-50 text-green-800';
                    } else {
                        output += '⚠️ Decryption worked but token format not recognized.';
                        resultDiv.className = 'result bg-yellow-50 text-yellow-800';
                    }
                    
                    resultDiv.textContent = output;
                } else {
                    resultDiv.textContent = '❌ Decryption failed: ' + (data.error || 'Unknown error');
                    resultDiv.className = 'result bg-red-50 text-red-800';
                }
            } catch (error) {
                resultDiv.textContent = '❌ Error: ' + error.message;
                resultDiv.className = 'result bg-red-50 text-red-800';
            } finally {
                button.disabled = false;
                button.textContent = 'Test Decryption';
            }
        }

        // Generic API test function
        async function testApiCall(action, param = null) {
            const resultDiv = document.getElementById(action + 'Result') || document.getElementById('refDataResult');
            const button = event.target;

            button.disabled = true;
            const originalText = button.textContent;
            button.textContent = 'Loading...';
            resultDiv.style.display = 'block';
            resultDiv.textContent = 'Making API call...';
            resultDiv.className = 'result bg-yellow-50 text-yellow-800';

            try {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('action', action);

                // Add required parameters based on action
                switch(action) {
                    case 'getswsprofile':
                        formData.append('swsAuthToken', document.getElementById('swsAuthToken').value || currentAuthToken);
                        break;
                    case 'getapplicationdetail':
                        formData.append('authToken', document.getElementById('authToken').value || currentAuthToken);
                        formData.append('applicationNumber', document.getElementById('applicationNumber').value || currentAppNumber);
                        break;
                    case 'listuserrepo':
                        if (param) formData.append('repoType', param);
                        formData.append('authToken', document.getElementById('repoAuthToken').value || currentAuthToken);
                        break;
                    case 'updatestatus':
                        formData.append('swsApplicationNo', document.getElementById('statusAppNo').value);
                        formData.append('applicationNoInProject', document.getElementById('statusProjectAppNo').value);
                        formData.append('swsApplicationStatusCode', document.getElementById('statusCode').value);
                        formData.append('statusDescriptionInProject', 'Test status update');
                        formData.append('lastAction', 'Test action');
                        formData.append('actionTakenName', 'Test User');
                        formData.append('actionTakenDesignation', 'Test Officer');
                        break;
                }

                const response = await fetch('{{ route("test.sws.handle") }}', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                let output = `📡 ${action.toUpperCase()} API RESULTS:\n\n`;
                output += `Status: ${data.success ? '✅ SUCCESS' : '❌ FAILED'}\n`;
                output += `HTTP Status: ${data.http_status || 'N/A'}\n\n`;
                
                if (data.success) {
                    output += `📋 RESPONSE DATA:\n${JSON.stringify(data.json, null, 2)}`;
                    resultDiv.className = 'result bg-green-50 text-green-800';
                    
                    // Store auth token from profile response
                    if (action === 'getswsprofile' && data.json && data.json.authToken) {
                        currentAuthToken = data.json.authToken;
                        document.getElementById('authToken').value = data.json.authToken;
                        document.getElementById('repoAuthToken').value = data.json.authToken;
                    }
                } else {
                    output += `❌ ERROR: ${data.error || 'Unknown error'}\n\n`;
                    output += `📄 RAW RESPONSE:\n${data.body || 'No response body'}`;
                    resultDiv.className = 'result bg-red-50 text-red-800';
                }
                
                resultDiv.textContent = output;
            } catch (error) {
                resultDiv.textContent = '❌ Network Error: ' + error.message;
                resultDiv.className = 'result bg-red-50 text-red-800';
            } finally {
                button.disabled = false;
                button.textContent = originalText;
            }
        }

        // Run complete test suite
        async function runCompleteTestSuite() {
            const button = event.target;
            button.disabled = true;
            button.textContent = 'Running Tests...';
            
            // Run tests in sequence
            await testDecryption();
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            if (currentAuthToken) {
                await testApiCall('getswsprofile');
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                await testApiCall('getapplicationdetail');
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                await testApiCall('listuserrepo');
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                await testApiCall('getdistricts');
                await new Promise(resolve => setTimeout(resolve, 1000));
                
                await testApiCall('getstatuscodelist');
            }
            
            button.disabled = false;
            button.textContent = '🚀 Run Complete Test Suite';
        }

        // Auto-run decryption on page load
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(testDecryption, 1000);
        });
    </script>
</body>
</html>