<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Donor;
use App\Entity\Donation;
use App\Entity\BloodInventory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // --- USERS ---
        $usersData = [
            ['username' => 'admin', 'password' => 'adminpassword', 'roles' => ['ROLE_ADMIN']],
            ['username' => 'staff', 'password' => 'staffpassword', 'roles' => ['ROLE_STAFF']],
            ['username' => 'nurse', 'password' => 'nursepassword', 'roles' => ['ROLE_NURSE']],
        ];

        foreach ($usersData as $userData) {
            $user = new User();
            $user->setUsername($userData['username']);
            $user->setRoles($userData['roles']);
            $user->setPassword($this->passwordHasher->hashPassword($user, $userData['password']));
            $manager->persist($user);
        }

        // --- BLOOD TYPES ---
        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        // --- DONOR DATA ---
        $donorData = [
            [
                'first_name' => 'John', 'last_name' => 'Doe',
                'dob' => '1990-06-15', 'blood_type' => 'O+',
                'gender' => 'Male', 'phone' => '+63-912-345-6789',
                'email' => 'john.doe@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Mary', 'last_name' => 'Smith',
                'dob' => '1985-09-21', 'blood_type' => 'A+',
                'gender' => 'Female', 'phone' => '+63-923-456-7890',
                'email' => 'mary.smith@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Robert', 'last_name' => 'Johnson',
                'dob' => '1992-03-11', 'blood_type' => 'B+',
                'gender' => 'Male', 'phone' => '+63-934-567-8901',
                'email' => 'robert.j@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Linda', 'last_name' => 'Brown',
                'dob' => '1988-11-30', 'blood_type' => 'AB+',
                'gender' => 'Female', 'phone' => '+63-945-678-9012',
                'email' => 'linda.brown@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Michael', 'last_name' => 'Davis',
                'dob' => '1995-05-04', 'blood_type' => 'O-',
                'gender' => 'Male', 'phone' => '+63-956-789-0123',
                'email' => 'michael.d@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Patricia', 'last_name' => 'Miller',
                'dob' => '1987-07-17', 'blood_type' => 'A-',
                'gender' => 'Female', 'phone' => '+63-967-890-1234',
                'email' => 'patricia.m@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'William', 'last_name' => 'Wilson',
                'dob' => '1993-01-02', 'blood_type' => 'B-',
                'gender' => 'Male', 'phone' => '+63-978-901-2345',
                'email' => 'william.w@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Barbara', 'last_name' => 'Moore',
                'dob' => '1991-04-23', 'blood_type' => 'AB-',
                'gender' => 'Female', 'phone' => '+63-989-012-3456',
                'email' => 'barbara.m@email.com', 'is_active' => false
            ],
            [
                'first_name' => 'James', 'last_name' => 'Taylor',
                'dob' => '1989-12-05', 'blood_type' => 'O+',
                'gender' => 'Male', 'phone' => '+63-990-123-4567',
                'email' => 'james.t@email.com', 'is_active' => true
            ],
            [
                'first_name' => 'Susan', 'last_name' => 'Anderson',
                'dob' => '1994-08-19', 'blood_type' => 'A+',
                'gender' => 'Female', 'phone' => '+63-901-234-5678',
                'email' => 'susan.a@email.com', 'is_active' => true
            ],
        ];

        $donationCenters = [
            'Vicente Sotto Memorial Medical Center',
            'Cebu Doctors\' University Hospital',
            'Chong Hua Hospital',
            'Red Cross Cebu Chapter',
            'Perpetual Succour Hospital'
        ];

        $donors = [];
        foreach ($donorData as $index => $data) {
            // Create Donor
            $donor = new Donor();
            $donor->setFirstName($data['first_name']);
            $donor->setLastName($data['last_name']);
            $donor->setDateOfBirth(new \DateTime($data['dob']));
            $donor->setBloodType($data['blood_type']);
            $donor->setGender($data['gender']);
            $donor->setPhone($data['phone']);
            $donor->setEmail($data['email']);
            $donor->setIsActive($data['is_active']);
            $donor->setAddress('Cebu City, Philippines');
            $donor->setLastDonationDate(new \DateTime('-' . rand(30, 120) . ' days'));
            $donor->setTotalDonations(rand(1, 15));
            $donor->setNotes("Regular donor, no complications");
            $manager->persist($donor);
            $donors[] = $donor;

            // Create 1-3 Donation records per donor
            $numDonations = rand(1, 3);
            for ($i = 0; $i < $numDonations; $i++) {
                $donation = new Donation();
                $donation->setDonor($donor);
                $donation->setDonationDate(new \DateTime('-' . rand(1, 365) . ' days'));
                $donation->setDonationCenter($donationCenters[array_rand($donationCenters)]);
                $donation->setUnitsCollected((string)(rand(350, 500) / 100)); // 3.5 to 5.0 units
                $donation->setDonationType(rand(0, 1) ? 'Whole Blood' : 'Platelet');
                $donation->setIsUrgent(rand(0, 10) > 8); // 20% urgent
                $donation->setHemoglobinLevel(rand(120, 160) / 10 . ' g/dL'); // 12.0 to 16.0 g/dL
                $donation->setBloodPressure(rand(110, 130) . '/' . rand(70, 85));
                $donation->setPulseRate(rand(60, 100));
                $donation->setStaffName('Staff ' . rand(1, 5));
                $donation->setNotes("Donation completed successfully");
                $manager->persist($donation);
            }
        }

        // --- BLOOD INVENTORY ---
        foreach ($bloodTypes as $bloodType) {
            $inventory = new BloodInventory();
            $inventory->setBloodType($bloodType);
            $inventory->setUnitsAvailable(rand(5, 50));
            $inventory->setLastUpdated(new \DateTime());
            $inventory->setExpiryDate(new \DateTime('+' . rand(20, 42) . ' days'));
            $inventory->setStorageLocation('Blood Bank Storage Unit ' . rand(1, 5));
            $inventory->setCriticalLevel(10);
            $inventory->setNotes("Regular stock");
            $manager->persist($inventory);
        }

        $manager->flush();
    }
}