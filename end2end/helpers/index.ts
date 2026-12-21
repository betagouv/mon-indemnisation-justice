import {choisirIdentiteFranceConnect, connexionAgent, connexionFranceConnect} from "./connexion";
import {formatYmd, hier} from "./date";
import {remplirChamp, selectionnerBoutonRadio, selectionnerMenu} from "./formulaire";
import {getItemDescription, getTitre} from "./titre";
import {getRessource} from "./ressources";
import {attendreCourriel, lienActivationCompte} from "./courriel";

export {
    attendreCourriel, lienActivationCompte,
    getTitre, getItemDescription,
    hier, formatYmd,
    selectionnerBoutonRadio, remplirChamp, selectionnerMenu,
    connexionAgent, connexionFranceConnect, choisirIdentiteFranceConnect,
    getRessource,
};


