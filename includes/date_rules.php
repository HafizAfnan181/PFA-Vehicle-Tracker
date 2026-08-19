<?php
/**
 * Shared date validation rules used for maintenance records and accidents:
 *
 *  1. The date cannot be earlier than the vehicle's Year of Manufacture
 *     (a vehicle can't have maintenance/accidents before it existed).
 *  2. The date cannot be a future date (nothing after today can be added).
 *
 * $yearOfManufacture may be null/empty (e.g. vehicle not linked, or the
 * field was left blank on the vehicle) -- in that case rule #1 is skipped.
 *
 * Returns ['valid' => bool, 'message' => string] -- message is only
 * meaningful when valid is false.
 */
function validate_record_date($date, $yearOfManufacture = null) {
    $date = trim((string)$date);

    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return ['valid' => false, 'message' => 'Please enter a valid date.'];
    }

    $today = new DateTime('today');
    if ($d > $today) {
        return ['valid' => false, 'message' => 'Date cannot be a future date.'];
    }

    if ($yearOfManufacture !== null && trim((string)$yearOfManufacture) !== '') {
        $year = intval($yearOfManufacture);
        if ($year > 0 && intval($d->format('Y')) < $year) {
            return ['valid' => false, 'message' => "Date cannot be earlier than the vehicle's year of manufacture ({$year})."];
        }
    }

    return ['valid' => true, 'message' => ''];
}
