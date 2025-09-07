<?php
/**
 * Enhanced System Entry Point
 * Allows users to choose between standard and enhanced versions
 */

session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // User is logged in, redirect to enhanced dashboard
    header('Location: /MediTrack/enhanced/public/dashboard_enhanced.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Enhanced System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
        }
        .feature-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .version-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-4">
                <i class="bi bi-heart-pulse"></i> MediTrack Enhanced
            </h1>
            <p class="lead mb-4">Advanced medication management with AI-powered scheduling, multi-channel notifications, and comprehensive analytics.</p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="/MediTrack/public/login.php" class="btn btn-light btn-lg">
                    <i class="bi bi-box-arrow-in-right"></i> Login to Enhanced System
                </a>
                <a href="/MediTrack/public/register_enhanced.php" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-person-plus"></i> Register for Enhanced
                </a>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="container py-5">
        <div class="row text-center mb-5">
            <div class="col-12">
                <h2 class="fw-bold mb-3">Enhanced Features</h2>
                <p class="text-muted">Experience the next generation of medication management</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- AI Scheduling -->
            <div class="col-md-4">
                <div class="card feature-card h-100 position-relative">
                    <span class="badge bg-primary version-badge">Enhanced</span>
                    <div class="card-body text-center p-4">
                        <i class="bi bi-robot text-primary" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">AI-Powered Scheduling</h5>
                        <p class="card-text">Intelligent medication scheduling based on your patterns, meal times, and lifestyle for optimal adherence.</p>
                    </div>
                </div>
            </div>

            <!-- Multi-Channel Notifications -->
            <div class="col-md-4">
                <div class="card feature-card h-100 position-relative">
                    <span class="badge bg-success version-badge">Enhanced</span>
                    <div class="card-body text-center p-4">
                        <i class="bi bi-bell text-success" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Smart Notifications</h5>
                        <p class="card-text">Multi-channel reminders via email, SMS, browser, and mobile with escalation alerts to caregivers.</p>
                    </div>
                </div>
            </div>

            <!-- Advanced Analytics -->
            <div class="col-md-4">
                <div class="card feature-card h-100 position-relative">
                    <span class="badge bg-info version-badge">Enhanced</span>
                    <div class="card-body text-center p-4">
                        <i class="bi bi-graph-up text-info" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Advanced Analytics</h5>
                        <p class="card-text">Comprehensive analytics with adherence tracking, pattern recognition, and role-specific insights.</p>
                    </div>
                </div>
            </div>

            <!-- Cloud Storage -->
            <div class="col-md-4">
                <div class="card feature-card h-100 position-relative">
                    <span class="badge bg-warning version-badge">Enhanced</span>
                    <div class="card-body text-center p-4">
                        <i class="bi bi-cloud text-warning" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Cloud Storage</h5>
                        <p class="card-text">Secure cloud storage for prescriptions, documents, and medical records with AWS S3 and Azure support.</p>
                    </div>
                </div>
            </div>

            <!-- Multi-Role Support -->
            <div class="col-md-4">
                <div class="card feature-card h-100 position-relative">
                    <span class="badge bg-danger version-badge">Enhanced</span>
                    <div class="card-body text-center p-4">
                        <i class="bi bi-people text-danger" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Multi-Role Support</h5>
                        <p class="card-text">Comprehensive support for patients, doctors, pharmacists, and administrators with role-specific features.</p>
                    </div>
                </div>
            </div>

            <!-- Prescription Management -->
            <div class="col-md-4">
                <div class="card feature-card h-100 position-relative">
                    <span class="badge bg-secondary version-badge">Enhanced</span>
                    <div class="card-body text-center p-4">
                        <i class="bi bi-file-medical text-secondary" style="font-size: 3rem;"></i>
                        <h5 class="card-title mt-3">Prescription Management</h5>
                        <p class="card-text">Complete prescription lifecycle management with verification, tracking, and digital document handling.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comparison Section -->
        <div class="row mt-5">
            <div class="col-12">
                <h3 class="text-center mb-4">Standard vs Enhanced</h3>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Feature</th>
                                <th class="text-center">Standard</th>
                                <th class="text-center">Enhanced</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Basic Medication Tracking</td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>AI-Powered Scheduling</td>
                                <td class="text-center"><i class="bi bi-x text-danger"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Multi-Channel Notifications</td>
                                <td class="text-center"><i class="bi bi-x text-danger"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Advanced Analytics</td>
                                <td class="text-center"><i class="bi bi-x text-danger"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Cloud Storage</td>
                                <td class="text-center"><i class="bi bi-x text-danger"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Multi-Role Support</td>
                                <td class="text-center"><i class="bi bi-x text-danger"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Prescription Management</td>
                                <td class="text-center"><i class="bi bi-x text-danger"></i></td>
                                <td class="text-center"><i class="bi bi-check text-success"></i></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="row mt-5">
            <div class="col-12 text-center">
                <h4 class="mb-4">Ready to Experience Enhanced MediTrack?</h4>
                <div class="d-flex gap-3 justify-content-center">
                    <a href="/MediTrack/public/login.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-box-arrow-in-right"></i> Login to Enhanced
                    </a>
                    <a href="/MediTrack/public/register_enhanced.php" class="btn btn-success btn-lg">
                        <i class="bi bi-person-plus"></i> Register for Enhanced
                    </a>
                    <a href="/MediTrack/enhanced/test.php" class="btn btn-outline-info btn-lg">
                        <i class="bi bi-gear"></i> System Test
                    </a>
                </div>
                <div class="mt-3">
                    <a href="/MediTrack/public/dashboard.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Standard Version
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light py-4 mt-5">
        <div class="container text-center">
            <p class="text-muted mb-0">&copy; 2025 MediTrack Enhanced. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
