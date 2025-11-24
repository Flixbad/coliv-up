<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class EmailService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private string $fromEmail = 'noreply@colivup.com',
        private string $fromName = 'Coliv\'up'
    ) {
    }

    /**
     * Envoie un email de notification à un utilisateur
     */
    public function sendNotificationEmail(User $user, Notification $notification): void
    {
        // Vérifier que l'utilisateur a un email valide
        if (!$user->getEmail()) {
            return;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($user->getEmail(), $user->getFirstName() . ' ' . $user->getLastName()))
                ->subject($notification->getTitle())
                ->htmlTemplate('emails/notification.html.twig')
                ->context([
                    'user' => $user,
                    'notification' => $notification,
                    'appName' => 'Coliv\'up',
                    'appUrl' => 'https://colivup.com', // À adapter selon votre domaine
                ]);

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Log l'erreur mais ne pas bloquer l'application
            error_log('Erreur lors de l\'envoi de l\'email de notification: ' . $e->getMessage());
        }
    }

    /**
     * Envoie un email de bienvenue à un nouvel utilisateur
     */
    public function sendWelcomeEmail(User $user): void
    {
        if (!$user->getEmail()) {
            return;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($user->getEmail(), $user->getFirstName() . ' ' . $user->getLastName()))
                ->subject('Bienvenue sur Coliv\'up !')
                ->htmlTemplate('emails/welcome.html.twig')
                ->context([
                    'user' => $user,
                    'appName' => 'Coliv\'up',
                    'appUrl' => 'https://colivup.com',
                ]);

            $this->mailer->send($email);
        } catch (\Exception $e) {
            error_log('Erreur lors de l\'envoi de l\'email de bienvenue: ' . $e->getMessage());
        }
    }

    /**
     * Envoie un email de confirmation de réservation
     */
    public function sendBookingConfirmationEmail(User $user, array $bookingData): void
    {
        if (!$user->getEmail()) {
            return;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($user->getEmail(), $user->getFirstName() . ' ' . $user->getLastName()))
                ->subject('Confirmation de votre réservation')
                ->htmlTemplate('emails/booking_confirmation.html.twig')
                ->context([
                    'user' => $user,
                    'booking' => $bookingData,
                    'appName' => 'Coliv\'up',
                    'appUrl' => 'https://colivup.com',
                ]);

            $this->mailer->send($email);
        } catch (\Exception $e) {
            error_log('Erreur lors de l\'envoi de l\'email de confirmation de réservation: ' . $e->getMessage());
        }
    }
}

