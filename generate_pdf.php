 <?php
session_start();
require_once 'vendor/autoload.php';
require_once 'db_connect.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Check if user is logged in
if (!isset($_SESSION['userID'])) {
    http_response_code(401);
    die('Unauthorized');
}

try {
    $userID = $_SESSION['userID'];
    
    // Fetch user data
    $userStmt = $conn->prepare("
        SELECT username, email, created_at 
        FROM users 
        WHERE userID = ?
    ");
    $userStmt->bind_param("i", $userID);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $user = $userResult->fetch_assoc();
    $userStmt->close();

    // Fetch user's posts
    $postsStmt = $conn->prepare("
        SELECT postID, postInfo, petClassification, petBreed, photoID, created_at 
        FROM posts 
        WHERE userID = ? 
        ORDER BY created_at DESC
    ");
    $postsStmt->bind_param("i", $userID);
    $postsStmt->execute();
    $postsResult = $postsStmt->get_result();
    $posts = [];
    while ($post = $postsResult->fetch_assoc()) {
        $posts[] = $post;
    }
    $postsStmt->close();

    // Fetch account info
    $accountStmt = $conn->prepare("
        SELECT profileInfo, profilePhotoID, created_at, updated_at 
        FROM myaccount 
        WHERE userID = ?
    ");
    $accountStmt->bind_param("i", $userID);
    $accountStmt->execute();
    $accountResult = $accountStmt->get_result();
    $account = $accountResult->fetch_assoc();
    $accountStmt->close();

    // Create formal HTML content for PDF
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>PetConnect - User Account Report</title>
        <style>
            body { 
                font-family: "Times New Roman", Times, serif; 
                margin: 0;
                padding: 0;
                color: #333;
                line-height: 1.4;
            }
            .header { 
                text-align: center; 
                margin-bottom: 30px; 
                border-bottom: 3px double #333; 
                padding-bottom: 15px;
            }
            .header h1 { 
                font-size: 24px; 
                margin: 0; 
                color: #2c3e50;
                font-weight: bold;
            }
            .header .subtitle { 
                font-size: 14px; 
                color: #666;
                margin-top: 5px;
            }
            .report-info {
                margin-bottom: 25px;
                font-size: 12px;
            }
            .section { 
                margin-bottom: 25px; 
                page-break-inside: avoid;
            }
            .section-title { 
                background-color: #f8f9fa; 
                padding: 8px 12px; 
                font-weight: bold; 
                border-left: 4px solid #2c3e50;
                margin-bottom: 15px;
                font-size: 14px;
            }
            .info-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 15px;
                font-size: 12px;
            }
            .info-table th {
                background-color: #f8f9fa;
                border: 1px solid #dee2e6;
                padding: 8px 12px;
                text-align: left;
                font-weight: bold;
                width: 30%;
            }
            .info-table td {
                border: 1px solid #dee2e6;
                padding: 8px 12px;
            }
            .stats-container {
                display: flex;
                justify-content: space-between;
                margin: 20px 0;
            }
            .stat-box {
                border: 1px solid #dee2e6;
                padding: 15px;
                text-align: center;
                flex: 1;
                margin: 0 10px;
                background-color: #f8f9fa;
            }
            .stat-box h3 {
                font-size: 12px;
                margin: 0 0 8px 0;
                color: #666;
                font-weight: normal;
            }
            .stat-number {
                font-size: 24px;
                font-weight: bold;
                color: #2c3e50;
            }
            .posts-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11px;
                margin-top: 10px;
            }
            .posts-table th {
                background-color: #2c3e50;
                color: white;
                padding: 8px 12px;
                text-align: left;
                border: 1px solid #dee2e6;
            }
            .posts-table td {
                border: 1px solid #dee2e6;
                padding: 8px 12px;
                vertical-align: top;
            }
            .posts-table tr:nth-child(even) {
                background-color: #f8f9fa;
            }
            .footer {
                margin-top: 30px;
                padding-top: 15px;
                border-top: 1px solid #dee2e6;
                font-size: 10px;
                color: #666;
                text-align: center;
            }
            .no-data {
                text-align: center;
                color: #666;
                font-style: italic;
                padding: 20px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>PETCONNECT USER ACCOUNT REPORT</h1>
            <div class="subtitle">Official Account Summary Document</div>
        </div>

        <div class="report-info">
            <table style="width: 100%; font-size: 12px;">
                <tr>
                    <td><strong>Report Generated:</strong> ' . date('F j, Y g:i A') . '</td>
                    <td style="text-align: right;"><strong>Report ID:</strong> PC-' . strtoupper(uniqid()) . '</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">ACCOUNT INFORMATION</div>
            <table class="info-table">
                <tr>
                    <th>Username</th>
                    <td>' . htmlspecialchars($user['username']) . '</td>
                </tr>
                <tr>
                    <th>Email Address</th>
                    <td>' . htmlspecialchars($user['email']) . '</td>
                </tr>
                <tr>
                    <th>Account Creation Date</th>
                    <td>' . date('F j, Y g:i A', strtotime($user['created_at'])) . '</td>
                </tr>
                <tr>
                    <th>Profile Last Updated</th>
                    <td>' . ($account ? date('F j, Y g:i A', strtotime($account['updated_at'])) : 'Not Available') . '</td>
                </tr>
                <tr>
                    <th>Account Status</th>
                    <td>Active</td>
                </tr>
            </table>
        </div>

        <div class="stats-container">
            <div class="stat-box">
                <h3>TOTAL POSTS</h3>
                <div class="stat-number">' . count($posts) . '</div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">POST HISTORY</div>';
    
    if (count($posts) > 0) {
        $html .= '
            <table class="posts-table">
                <thead>
                    <tr>
                        <th>Post Date</th>
                        <th>Post Description</th>
                        <th>Pet Classification</th>
                        <th>Pet Breed</th>
                        <th>Media</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($posts as $post) {
            $contentPreview = strlen($post['postInfo']) > 50 ? 
                substr(htmlspecialchars($post['postInfo']), 0, 50) . '...' : 
                htmlspecialchars($post['postInfo']);
            
            // Handle empty classification
            $petClassification = !empty($post['petClassification']) ? 
                htmlspecialchars($post['petClassification']) : 'No Classification';
            
            // Handle empty species
            $petBreed = !empty($post['petBreed']) ? 
                htmlspecialchars($post['petBreed']) : 'No Species';
            
            // Media information
            $mediaInfo = !empty($post['photoID']) ? 'Has Photo' : 'No Media';
                
            $html .= '
                    <tr>
                        <td>' . date('M j, Y g:i A', strtotime($post['created_at'])) . '</td>
                        <td>' . $contentPreview . '</td>
                        <td>' . $petClassification . '</td>
                        <td>' . $petBreed . '</td>
                        <td>' . $mediaInfo . '</td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>';
    } else {
        $html .= '<div class="no-data">No posts have been created by this account.</div>';
    }
    
    $html .= '
        </div>
        
        <div class="section">
            <div class="section-title">PROFILE INFORMATION</div>
            <table class="info-table">
                <tr>
                    <th>Profile Description</th>
                    <td>' . ($account && !empty($account['profileInfo']) ? htmlspecialchars($account['profileInfo']) : 'No profile information available.') . '</td>
                </tr>
                <tr>
                    <th>Profile Photo</th>
                    <td>' . ($account && !empty($account['profilePhotoID']) ? 'Has Profile Photo' : 'No profile photo') . '</td>
                </tr>
            </table>
        </div>

        <div class="footer">
            This document was automatically generated by PetConnect System.<br>
            Confidential - For account holder use only.<br>
            Generated on: ' . date('F j, Y \a\t g:i A') . '
        </div>
    </body>
    </html>';

    // Configure dompdf
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'Times');
    $options->set('isHtml5ParserEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Output the PDF for viewing, while the browser will handle download option
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="PetConnect_Account_Report_' . date('Y-m-d') . '.pdf"');
    echo $dompdf->output();

} catch (Exception $e) {
    http_response_code(500);
    die('Error generating PDF: ' . $e->getMessage());
}
?>