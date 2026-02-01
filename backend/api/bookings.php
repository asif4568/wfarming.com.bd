<?php
/**
 * W Farming - Bookings API
 *
 * Handles all farm visit booking-related API endpoints:
 * - POST /bookings - Create new booking
 * - GET /bookings - List all bookings (admin)
 * - GET /bookings/{id} - Get single booking
 * - PUT /bookings/{id} - Update booking
 * - DELETE /bookings/{id} - Cancel booking
 */

// Define app constant
define('WFARMING', true);

// Headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include required files
require_once __DIR__ . '/../config/database.php';

/**
 * Bookings API Class
 */
class BookingsAPI {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Handle API request
     */
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $_SERVER['REQUEST_URI'];

        // Parse booking ID from URL if present
        $bookingId = null;
        if (preg_match('/\/bookings\/(\d+)/', $uri, $matches)) {
            $bookingId = (int)$matches[1];
        }

        // Check for experience types endpoint
        if (strpos($uri, '/bookings/experiences') !== false) {
            return $this->getExperienceTypes();
        }

        // Check for available dates endpoint
        if (strpos($uri, '/bookings/availability') !== false) {
            return $this->checkAvailability();
        }

        try {
            switch ($method) {
                case 'GET':
                    if ($bookingId) {
                        return $this->getBooking($bookingId);
                    }
                    return $this->listBookings();

                case 'POST':
                    return $this->createBooking();

                case 'PUT':
                    if (!$bookingId) {
                        return $this->errorResponse('Booking ID required', 400);
                    }
                    return $this->updateBooking($bookingId);

                case 'DELETE':
                    if (!$bookingId) {
                        return $this->errorResponse('Booking ID required', 400);
                    }
                    return $this->cancelBooking($bookingId);

                default:
                    return $this->errorResponse('Method not allowed', 405);
            }
        } catch (Exception $e) {
            error_log("Bookings API Error: " . $e->getMessage());
            return $this->errorResponse('Internal server error', 500);
        }
    }

    /**
     * Create new booking
     */
    private function createBooking() {
        $input = json_decode(file_get_contents('php://input'), true);

        // Validate required fields
        $required = ['full_name', 'phone', 'email', 'experience_type', 'visit_date', 'num_adults'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return $this->errorResponse("Field '{$field}' is required", 400);
            }
        }

        // Validate visit date
        $visitDate = strtotime($input['visit_date']);
        $minDate = strtotime('+' . $this->getSetting('booking_lead_days', 3) . ' days');

        if ($visitDate < $minDate) {
            return $this->errorResponse('Please select a date at least 3 days from today', 400);
        }

        // Validate experience type
        $experience = $this->db->fetchOne(
            "SELECT * FROM experience_types WHERE slug = ? AND is_active = 1",
            [$input['experience_type']]
        );

        if (!$experience) {
            return $this->errorResponse('Invalid experience type', 400);
        }

        // Validate guest numbers
        $numAdults = max(1, (int)$input['num_adults']);
        $numChildren = max(0, (int)($input['num_children'] ?? 0));
        $totalGuests = $numAdults + $numChildren;

        if ($totalGuests < $experience['min_guests']) {
            return $this->errorResponse("Minimum {$experience['min_guests']} guests required for this experience", 400);
        }

        if ($totalGuests > $experience['max_guests']) {
            return $this->errorResponse("Maximum {$experience['max_guests']} guests allowed for this experience", 400);
        }

        // Check availability for the date
        $existingBookings = $this->db->fetchOne(
            "SELECT SUM(total_guests) as booked
             FROM farm_bookings
             WHERE visit_date = ? AND status NOT IN ('cancelled', 'no_show')",
            [$input['visit_date']]
        );

        $currentBookings = (int)($existingBookings['booked'] ?? 0);
        $maxDailyCapacity = (int)$this->getSetting('max_daily_visitors', 50);

        if (($currentBookings + $totalGuests) > $maxDailyCapacity) {
            return $this->errorResponse('Sorry, this date is fully booked. Please choose another date.', 400);
        }

        $this->db->beginTransaction();

        try {
            // Create or find customer
            $customerId = $this->findOrCreateCustomer([
                'full_name' => $this->sanitize($input['full_name']),
                'phone' => $this->sanitize($input['phone']),
                'email' => $this->sanitize($input['email']),
                'address' => $this->sanitize($input['address'] ?? ''),
                'city' => $this->sanitize($input['city'] ?? ''),
                'postcode' => $this->sanitize($input['postcode'] ?? '')
            ]);

            // Generate booking number
            $bookingNumber = $this->generateBookingNumber();

            // Calculate pricing
            $priceAdult = (float)$experience['price_adult'];
            $priceChild = (float)($experience['price_child'] ?? ($priceAdult * 0.5));
            $totalAmount = ($numAdults * $priceAdult) + ($numChildren * $priceChild);

            // Create booking
            $bookingId = $this->db->insert('farm_bookings', [
                'booking_number' => $bookingNumber,
                'customer_id' => $customerId,
                'experience_type' => $input['experience_type'],
                'status' => 'pending',
                'visit_date' => $input['visit_date'],
                'visit_time' => $this->sanitize($input['visit_time'] ?? '09:00:00'),
                'num_adults' => $numAdults,
                'num_children' => $numChildren,
                'price_per_person' => $priceAdult,
                'total_amount' => $totalAmount,
                'payment_status' => 'pending',
                'dietary_requirements' => $this->sanitize($input['dietary_requirements'] ?? ''),
                'special_requests' => $this->sanitize($input['special_requests'] ?? '')
            ]);

            $this->db->commit();

            // Create notification for admin
            $this->createNotification(
                null,
                'booking',
                'New Farm Booking',
                "New booking #{$bookingNumber} for {$experience['name']} on {$input['visit_date']}",
                "/cms/bookings/{$bookingId}"
            );

            // Return success response
            return $this->successResponse([
                'booking_id' => $bookingId,
                'booking_number' => $bookingNumber,
                'experience' => $experience['name'],
                'visit_date' => $input['visit_date'],
                'total_guests' => $totalGuests,
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'message' => 'Booking submitted successfully. We will confirm your booking within 24 hours.'
            ], 201);

        } catch (Exception $e) {
            $this->db->rollback();
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get single booking
     */
    private function getBooking($bookingId) {
        $booking = $this->db->fetchOne(
            "SELECT fb.*, c.full_name, c.phone, c.email, et.name as experience_name, et.duration, et.includes
             FROM farm_bookings fb
             JOIN customers c ON fb.customer_id = c.id
             LEFT JOIN experience_types et ON fb.experience_type = et.slug
             WHERE fb.id = ?",
            [$bookingId]
        );

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        return $this->successResponse($booking);
    }

    /**
     * List bookings with filters
     */
    private function listBookings() {
        // Get query parameters
        $status = $_GET['status'] ?? null;
        $experienceType = $_GET['experience_type'] ?? null;
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;
        $search = $_GET['search'] ?? null;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(10, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        // Build query
        $where = ['1=1'];
        $params = [];

        if ($status) {
            $where[] = 'fb.status = ?';
            $params[] = $status;
        }

        if ($experienceType) {
            $where[] = 'fb.experience_type = ?';
            $params[] = $experienceType;
        }

        if ($dateFrom) {
            $where[] = 'fb.visit_date >= ?';
            $params[] = $dateFrom;
        }

        if ($dateTo) {
            $where[] = 'fb.visit_date <= ?';
            $params[] = $dateTo;
        }

        if ($search) {
            $where[] = '(fb.booking_number LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $whereClause = implode(' AND ', $where);

        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM farm_bookings fb
                     JOIN customers c ON fb.customer_id = c.id
                     WHERE {$whereClause}";
        $total = $this->db->fetchOne($countSql, $params)['total'];

        // Get bookings
        $sql = "SELECT fb.*, c.full_name, c.phone, c.email, et.name as experience_name
                FROM farm_bookings fb
                JOIN customers c ON fb.customer_id = c.id
                LEFT JOIN experience_types et ON fb.experience_type = et.slug
                WHERE {$whereClause}
                ORDER BY fb.visit_date ASC, fb.created_at DESC
                LIMIT {$limit} OFFSET {$offset}";

        $bookings = $this->db->fetchAll($sql, $params);

        return $this->successResponse([
            'bookings' => $bookings,
            'pagination' => [
                'total' => (int)$total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }

    /**
     * Update booking
     */
    private function updateBooking($bookingId) {
        $input = json_decode(file_get_contents('php://input'), true);

        // Get existing booking
        $booking = $this->db->fetchOne("SELECT * FROM farm_bookings WHERE id = ?", [$bookingId]);
        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        // Prepare update data
        $updateData = [];
        $allowedFields = [
            'status', 'payment_status', 'visit_date', 'visit_time',
            'num_adults', 'num_children', 'dietary_requirements',
            'special_requests', 'internal_notes'
        ];

        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateData[$field] = $this->sanitize($input[$field]);
            }
        }

        // Handle status change
        if (isset($input['status']) && $input['status'] !== $booking['status']) {
            $updateData['status'] = $input['status'];

            // Set timestamps based on status
            if ($input['status'] === 'confirmed') {
                $updateData['confirmed_at'] = date('Y-m-d H:i:s');
            } elseif ($input['status'] === 'cancelled') {
                $updateData['cancelled_at'] = date('Y-m-d H:i:s');
                $updateData['cancellation_reason'] = $this->sanitize($input['cancellation_reason'] ?? '');
            }
        }

        // Recalculate total if guest numbers changed
        if (isset($input['num_adults']) || isset($input['num_children'])) {
            $experience = $this->db->fetchOne(
                "SELECT * FROM experience_types WHERE slug = ?",
                [$booking['experience_type']]
            );

            if ($experience) {
                $numAdults = (int)($input['num_adults'] ?? $booking['num_adults']);
                $numChildren = (int)($input['num_children'] ?? $booking['num_children']);
                $priceAdult = (float)$experience['price_adult'];
                $priceChild = (float)($experience['price_child'] ?? ($priceAdult * 0.5));

                $updateData['total_amount'] = ($numAdults * $priceAdult) + ($numChildren * $priceChild);
            }
        }

        if (empty($updateData)) {
            return $this->errorResponse('No valid fields to update', 400);
        }

        $this->db->update('farm_bookings', $updateData, 'id = :id', ['id' => $bookingId]);

        return $this->successResponse([
            'message' => 'Booking updated successfully',
            'booking_id' => $bookingId
        ]);
    }

    /**
     * Cancel booking
     */
    private function cancelBooking($bookingId) {
        $input = json_decode(file_get_contents('php://input'), true);

        $booking = $this->db->fetchOne("SELECT * FROM farm_bookings WHERE id = ?", [$bookingId]);
        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        // Check if booking can be cancelled
        if (in_array($booking['status'], ['completed', 'cancelled', 'no_show'])) {
            return $this->errorResponse('Booking cannot be cancelled', 400);
        }

        // Check if cancellation is within allowed timeframe (24 hours before visit)
        $visitDate = strtotime($booking['visit_date']);
        $now = time();
        $hoursUntilVisit = ($visitDate - $now) / 3600;

        $refundEligible = $hoursUntilVisit >= 24;

        $this->db->update('farm_bookings', [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'cancellation_reason' => $this->sanitize($input['reason'] ?? 'Cancelled by customer'),
            'payment_status' => $refundEligible && $booking['payment_status'] === 'paid' ? 'refunded' : $booking['payment_status']
        ], 'id = :id', ['id' => $bookingId]);

        return $this->successResponse([
            'message' => 'Booking cancelled successfully',
            'booking_id' => $bookingId,
            'refund_eligible' => $refundEligible
        ]);
    }

    /**
     * Get available experience types
     */
    private function getExperienceTypes() {
        $experiences = $this->db->fetchAll(
            "SELECT * FROM experience_types WHERE is_active = 1 ORDER BY display_order ASC"
        );

        return $this->successResponse($experiences);
    }

    /**
     * Check availability for a date
     */
    private function checkAvailability() {
        $date = $_GET['date'] ?? null;
        $month = $_GET['month'] ?? null;

        if (!$date && !$month) {
            return $this->errorResponse('Date or month parameter required', 400);
        }

        $maxDaily = (int)$this->getSetting('max_daily_visitors', 50);

        if ($date) {
            // Check specific date
            $booked = $this->db->fetchOne(
                "SELECT COALESCE(SUM(num_adults + num_children), 0) as total_booked
                 FROM farm_bookings
                 WHERE visit_date = ? AND status NOT IN ('cancelled', 'no_show')",
                [$date]
            );

            $available = $maxDaily - (int)$booked['total_booked'];

            return $this->successResponse([
                'date' => $date,
                'total_capacity' => $maxDaily,
                'booked' => (int)$booked['total_booked'],
                'available' => max(0, $available),
                'is_available' => $available > 0
            ]);
        }

        // Get availability for entire month
        $year = substr($month, 0, 4);
        $monthNum = substr($month, 5, 2);
        $startDate = "{$year}-{$monthNum}-01";
        $endDate = date('Y-m-t', strtotime($startDate));

        $bookings = $this->db->fetchAll(
            "SELECT visit_date, SUM(num_adults + num_children) as total_booked
             FROM farm_bookings
             WHERE visit_date BETWEEN ? AND ? AND status NOT IN ('cancelled', 'no_show')
             GROUP BY visit_date",
            [$startDate, $endDate]
        );

        $availability = [];
        $currentDate = new DateTime($startDate);
        $end = new DateTime($endDate);

        while ($currentDate <= $end) {
            $dateStr = $currentDate->format('Y-m-d');
            $booked = 0;

            foreach ($bookings as $booking) {
                if ($booking['visit_date'] === $dateStr) {
                    $booked = (int)$booking['total_booked'];
                    break;
                }
            }

            $availability[] = [
                'date' => $dateStr,
                'booked' => $booked,
                'available' => max(0, $maxDaily - $booked),
                'is_available' => ($maxDaily - $booked) > 0
            ];

            $currentDate->modify('+1 day');
        }

        return $this->successResponse([
            'month' => $month,
            'total_capacity_per_day' => $maxDaily,
            'availability' => $availability
        ]);
    }

    /**
     * Find or create customer
     */
    private function findOrCreateCustomer($data) {
        // Try to find existing customer by phone or email
        $customer = $this->db->fetchOne(
            "SELECT id FROM customers WHERE phone = ? OR email = ?",
            [$data['phone'], $data['email']]
        );

        if ($customer) {
            // Update customer info
            $this->db->update('customers', [
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'postcode' => $data['postcode']
            ], 'id = :id', ['id' => $customer['id']]);

            return $customer['id'];
        }

        // Create new customer
        return $this->db->insert('customers', $data);
    }

    /**
     * Generate booking number
     */
    private function generateBookingNumber() {
        $datePrefix = date('Ymd');
        $count = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM farm_bookings WHERE DATE(created_at) = CURDATE()"
        )['count'];

        return 'BK' . $datePrefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create notification
     */
    private function createNotification($userId, $type, $title, $message, $link = null) {
        try {
            $this->db->insert('notifications', [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'link' => $link
            ]);
        } catch (Exception $e) {
            // Log but don't fail the main operation
            error_log("Failed to create notification: " . $e->getMessage());
        }
    }

    /**
     * Get setting value
     */
    private function getSetting($key, $default = null) {
        $setting = $this->db->fetchOne(
            "SELECT setting_value FROM settings WHERE setting_key = ?",
            [$key]
        );

        return $setting ? $setting['setting_value'] : $default;
    }

    /**
     * Sanitize input
     */
    private function sanitize($value) {
        if ($value === null) return null;
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Success response
     */
    private function successResponse($data, $code = 200) {
        http_response_code($code);
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        exit();
    }

    /**
     * Error response
     */
    private function errorResponse($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
        exit();
    }
}

// Run API
$api = new BookingsAPI();
$api->handleRequest();
