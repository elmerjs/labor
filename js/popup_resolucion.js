// JavaScript para manejar el comportamiento del Popup
$(document).ready(function(){
    $("#openForm").click(function(){
        $("#overlay").fadeIn(300);
    });

    $("#closeForm, .overlay").click(function(){
        $("#overlay").fadeOut(300);
    });
});