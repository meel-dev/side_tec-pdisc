////////////////////////////////////////////////
REEMPLACEN CADA DIRECTORIO CON SUS CORRESPONDIENTES CONTENIDOS
NO USEN DOCTYPE HTML
PARA LOS ARCHIVOS QUE SIRVEN DE INDEX PARA CADA ROL, NO USAR TAGS COMO HTML, HEAD O BODY
////////////////////////////////////////////////

SI USAN VISUAL STUDIO CODE DESCARGUEN LA EXTENSION "Live Share" Y
ENTREN A ESTE ENLACE PARA PROGRAMAR COMPARTIDO Y NO SOBREESCRIBIR COSAS:
https://prod.liveshare.vsengsaas.visualstudio.com/join?71FE68512897B15A967A10452868B869041B
SI ENTRAN COMO INVITADO (SIN CUENTA DE GITHUB) TIENEN QUE ESPERAR A QUE LOS ACEPTE (JOA)
https://stackoverflow.com/questions/8556593/how-to-dynamically-hide-an-object-in-javascript

<html>
    <head>
    </head>
    <body>
        <h1>My First Web Page</h1>
        <p>My First Paragraph</p>
        <p id="demo"> Clicking the button will hide this content.</p>
        <button id="but" type="button" onclick=objectHide()>Click to hide</button>
        
        <script>
            function objectHide() {
                document.getElementById("demo").style.display = "none";
                document.getElementById("but").style.display = "none";
            }
        </script>
    </body>
</html>