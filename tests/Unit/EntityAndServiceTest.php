<?php

namespace App\Tests\Unit;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Service\FileUploaderService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class EntityAndServiceTest extends TestCase
{
    public function testEventRemainingSeatsCalculation(): void
    {
        $event = (new Event())
            ->setTitle('Test Workshop')
            ->setCapacity(10)
            ->setPrice('25.00')
            ->setIsAvailable(true)
            ->setStartAt(new \DateTimeImmutable('+5 days'))
            ->setEndAt(new \DateTimeImmutable('+5 days +2 hours'));

        $confirmed = (new Reservation())->setSeats(3)->setStatus(Reservation::STATUS_CONFIRMED);
        $pending = (new Reservation())->setSeats(2)->setStatus(Reservation::STATUS_PENDING);
        $cancelled = (new Reservation())->setSeats(4)->setStatus(Reservation::STATUS_CANCELLED);

        $event->getReservations()->add($confirmed);
        $event->getReservations()->add($pending);
        $event->getReservations()->add($cancelled);

        $this->assertSame(5, $event->getReservedSeatsCount());
        $this->assertSame(5, $event->getRemainingSeats());
        $this->assertTrue($event->isBookable());
    }

    public function testReservationCancellationRules(): void
    {
        $futureEvent = (new Event())
            ->setStartAt(new \DateTimeImmutable('+3 days'))
            ->setEndAt(new \DateTimeImmutable('+3 days +2 hours'));

        $pastEvent = (new Event())
            ->setStartAt(new \DateTimeImmutable('-2 days'))
            ->setEndAt(new \DateTimeImmutable('-2 days +2 hours'));

        $resFuturePending = (new Reservation())->setEvent($futureEvent)->setStatus(Reservation::STATUS_PENDING);
        $resFutureRejected = (new Reservation())->setEvent($futureEvent)->setStatus(Reservation::STATUS_REJECTED);
        $resPastConfirmed = (new Reservation())->setEvent($pastEvent)->setStatus(Reservation::STATUS_CONFIRMED);

        $this->assertTrue($resFuturePending->canBeCancelledByUser());
        $this->assertFalse($resFutureRejected->canBeCancelledByUser());
        $this->assertFalse($resPastConfirmed->canBeCancelledByUser());
    }

    public function testFileUploaderRejectsDangerousPhpFile(): void
    {
        $tmpDir = sys_get_temp_dir() . '/ch_upload_test_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0755, true);

        $maliciousFile = $tmpDir . '/shell.php';
        file_put_contents($maliciousFile, '<?php echo "hacked"; ?>');

        $uploadedFile = new UploadedFile($maliciousFile, 'shell.php', 'application/x-php', null, true);
        $uploader = new FileUploaderService($tmpDir);

        $this->expectException(\InvalidArgumentException::class);
        try {
            $uploader->upload($uploadedFile, 'articles');
        } finally {
            @unlink($maliciousFile);
            @rmdir($tmpDir);
        }
    }
}
