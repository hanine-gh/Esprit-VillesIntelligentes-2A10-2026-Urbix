// Checks of the two login forms
// Admin form: both fields are required
function verifierAdmin() {
    var identifiant = document.getElementById("identifiant").value;

    var motdepasse = document.getElementById("mot_de_passe").value;

    if (identifiant === "" || motdepasse === "") {
        alert("Please fill in all fields");
        return false;
    }

    return true;
}

// User form: the name is required
function verifierUser() {
    var nom = document.getElementsByName("nom")[0].value;

    if (nom === "") {
        alert("Please enter your name");
        return false;
    }

    return true;
}

// Show the login error
function afficherErreur() {
    var adresse = window.location.search;

    if (adresse.indexOf("erreur=1") !== -1) {
        document.getElementById("message").innerHTML = "Incorrect login, try again.";
    }
}
