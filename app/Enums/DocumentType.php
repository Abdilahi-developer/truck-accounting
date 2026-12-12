<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentType: string
{
    case CDL = 'cdl';
    case MedicalCard = 'medical_card';
    case Insurance = 'insurance';
    case Registration = 'registration';
    case IFTA = 'ifta';
    case IRP = 'irp';
    case UCR = 'ucr';
    case BOC3 = 'boc3';
    case MCAuthorityLetter = 'mc_authority_letter';
    case W9 = 'w9';
    case CarrierAgreement = 'carrier_agreement';
    case LeaseAgreement = 'lease_agreement';
    case RateCon = 'rate_con';
    case BOL = 'bol';
    case POD = 'pod';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CDL => 'CDL',
            self::MedicalCard => 'Medical Card',
            self::Insurance => 'Insurance',
            self::Registration => 'Registration',
            self::IFTA => 'IFTA',
            self::IRP => 'IRP',
            self::UCR => 'UCR',
            self::BOC3 => 'BOC-3',
            self::MCAuthorityLetter => 'MC Authority Letter',
            self::W9 => 'W-9',
            self::CarrierAgreement => 'Carrier Agreement',
            self::LeaseAgreement => 'Lease Agreement',
            self::RateCon => 'Rate Confirmation',
            self::BOL => 'Bill of Lading',
            self::POD => 'Proof of Delivery',
            self::Other => 'Other',
        };
    }

    /** Does this document type carry an expiry date we should alert on? */
    public function expires(): bool
    {
        return in_array($this, [
            self::CDL,
            self::MedicalCard,
            self::Insurance,
            self::Registration,
            self::IFTA,
            self::IRP,
            self::UCR,
            self::BOC3,
            self::MCAuthorityLetter,
        ]);
    }

    /** Polymorphic target — does this document attach to a driver, truck, or company? */
    public function appliesTo(): array
    {
        return match ($this) {
            self::CDL, self::MedicalCard, self::W9, self::LeaseAgreement => ['driver'],
            self::Insurance, self::Registration, self::IFTA, self::IRP => ['truck'],
            self::UCR, self::BOC3, self::MCAuthorityLetter, self::CarrierAgreement => ['company'],
            self::RateCon, self::BOL, self::POD => ['load'],
            default => ['driver', 'truck', 'company'],
        };
    }
}
