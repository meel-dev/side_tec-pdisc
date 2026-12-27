//document.addEventListener('keydown', function(e) {if (e.key === "F12"){e.preventDefault();}});
document.addEventListener('contextmenu', function(e) {e.preventDefault();});
//const signInBtnLink = document.querySelector('.signInBtn-link');
//const signUpBtnLink = document.querySelector('.signUpBtn-link'); 
//const wrapper = document.querySelector('.wrapper');
/* const toggleSwitch = document.querySelector('.checkbox'); */

// signUpBtnLink.addEventListener('click', () => {
//     wrapper.classList.toggle('active');
// });

// signInBtnLink.addEventListener('click', () => {
//     wrapper.classList.toggle('active');
// });
//CONSIDERAR MOVER CADA FUNCION A UN ARCHIVO DIFERENTE
function mostrarPwd(){
	var cambio = document.getElementById("contrasena");
	if(cambio.type == "password"){
		cambio.type = "text";
		$('.icon').removeClass('fa fa-eye-slash').addClass('fa fa-eye');
	}else{
		cambio.type = "password";
		$('.icon').removeClass('fa fa-eye').addClass('fa fa-eye-slash');
	}
} 
//CONSIDERAR MOVER CADA FUNCION A UN ARCHIVO DIFERENTE
function mostrarRegistro(){
	var cambio = document.getElementById("contrasena_r");
	if(cambio.type == "password"){
		cambio.type = "text";
		$('.icon_r').removeClass('fa fa-eye-slash').addClass('fa fa-eye');
	}else{
		cambio.type = "password";
		$('.icon_r').removeClass('fa fa-eye').addClass('fa fa-eye-slash');
	}
}
//CONSIDERAR MOVER CADA FUNCION A UN ARCHIVO DIFERENTE
// $(document).ready(function () {
// 	$('#ShowPassword').click(function () {
// 	$('#Password').attr('type', $(this).is(':checked') ? 'text' : 'password');
// 	});
// }); 

/* toggleSwitch.addEventListener('change', function() {
  if(this.checked) {
    body.classList.add('light-mode');
    wrapper.classList.add('light-mode');
  } else {
    body.classList.remove('light-mode');
    wrapper.classList.remove('light-mode');
  } 
}); */
let btn = document.querySelector('#btn');
let slidebar = document.querySelector('.sidebar');
let listItem = document.querySelectorAll('.list-item');


btn.onclick = function () {
    slidebar.classList.toggle('active');
    slidebar.classList.toggle('hidden');
	document.getElementById("guille").style.display = "none";
}



