<?php

namespace App\Twig;

use App\Repository\HoraireRepository;
use Twig\Attribute\AsTwigFunction;

class HoraireExtension
{
    public function __construct(
        private readonly HoraireRepository $horaireRepository,
    ) {
    }

    #[AsTwigFunction('horaires')]
    public function afficherHoraires(): array
    {
        return $this->horaireRepository->findBy([], ['id' => 'ASC']);
    }
}