<?php

namespace MonIndemnisationJustice\Enum;

enum ProfilInscription: string
{
    case PARTICULIER = 'particulier';
    case PERSONNE_MORALE = 'personne_morale';
    case AVOCAT = 'avocat';
}
