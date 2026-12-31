<?php
declare(strict_types=1);

const VERIFICATION_METHODS = [
    'cooperative' => 'Cooperative membership',
    'registration' => 'Farm registration',
    'visit' => 'Arrange a farm visit',
];

function latestApplication(int $userId): ?array
{
    return row('SELECT * FROM farmer_applications WHERE user_id=? ORDER BY id DESC LIMIT 1', [$userId]);
}

function applyAsFarmer(): never
{
    global $user;
    requireRole('buyer', 'farmer');
    $district = validateDistrict();
    $locality = requireText('locality', 'your municipality and ward', 120);
    $products = requireText('products', 'what you grow or raise', 250);
    $method = post('method');
    if (!isset(VERIFICATION_METHODS[$method])) {
        throw new DomainException('Choose how an administrator can verify your farm.');
    }
    $evidence = requireText('evidence', 'your verification details', 250);

    transaction(function () use ($user, $district, $locality, $products, $method, $evidence) {
        // Both submission and review lock the account first, including the first application.
        $account = row('SELECT role, verified, active FROM users WHERE id=? FOR UPDATE', [$user['id']]);
        if (!$account['active'] || $account['role'] === 'admin') {
            throw new DomainException('This account cannot submit an application.');
        }
        if ($account['role'] === 'farmer' && $account['verified']) {
            throw new DomainException('Your farmer account is already verified.');
        }
        $previous = latestApplication($user['id']);
        if (($previous['decision'] ?? '') === 'pending' || (int) post('previous') !== (int) ($previous['id'] ?? 0)) {
            throw new DomainException('Your application has changed. Reload to see its current status.');
        }
        query('INSERT INTO farmer_applications (user_id, farm_district, locality, products, method, evidence)
               VALUES (?, ?, ?, ?, ?, ?)', [$user['id'], $district, $locality, $products, $method, $evidence]);
        query("UPDATE users SET role='farmer', verified=0 WHERE id=?", [$user['id']]);
    });
    $_SESSION['mode'] = 'farmer';
    redirect('?page=sell', 'Application sent for review.');
}

function reviewApplication(): never
{
    global $user;
    requireRole('admin');
    $id = (int) get('id');
    $decision = post('decision');
    if (!in_array($decision, ['approved', 'changes'], true)) {
        throw new DomainException('Choose a review decision.');
    }
    $note = requireText('review_note', 'what you checked or what needs correcting', 500);
    transaction(function () use ($user, $id, $decision, $note) {
        $account = row("SELECT u.id, u.active, u.verified FROM users u
                        JOIN farmer_applications a ON a.user_id=u.id
                        WHERE a.id=? AND u.role='farmer' FOR UPDATE", [$id]);
        if (!$account || $account['id'] === $user['id'] || !$account['active'] || $account['verified']) {
            throw new DomainException('This account is unavailable for review.');
        }
        $application = latestApplication($account['id']);
        if ($application['id'] !== $id || $application['decision'] !== 'pending') {
            throw new DomainException('This application has already been reviewed.');
        }
        query('UPDATE farmer_applications SET decision=?, review_note=?, reviewed_by=?, reviewed_at=CURRENT_TIMESTAMP
               WHERE id=?', [$decision, $note, $user['id'], $id]);
        if ($decision === 'approved') {
            query('UPDATE users SET verified=1 WHERE id=?', [$account['id']]);
        }
        recordModeration($decision === 'approved' ? 'farmer-approved' : 'farmer-changes', $note, $account['id']);
    });
    redirect('?page=admin', $decision === 'approved' ? 'Farmer verified.' : 'Changes requested.');
}
