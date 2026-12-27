function ShowPassword() {
   var Pass = document.getElementById("Pwd");
   if (Pass.type === "password") {
     Pass.type = "text";
   } else {
     Pass.type = "password";
   }
   /*sirve para la contraseña, oculta o muestra la contraseña*/
 }