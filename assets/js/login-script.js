function login(){
    const username = document.getElementById("username").value;
    const password = document.getElementById("password").value;
    const message = document.getElementById("message");

    if(username ==="admin" && password ==="admin123"){
        message.style.color="green";
        message.textContent="Login succesful";
    }
    else{
        message.style.color="red";
        message.textContent="Invalid username or password"
    }
}