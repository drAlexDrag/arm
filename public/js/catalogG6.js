$(document).ready(function(){
  $('#searchNumber').keydown(function(e) {
    if(e.keyCode === 13) {
      searchNumber()
    }
  });

  document.cookie = "catalogDownload=false";
  $('#sector').html('')
  $('#sectorplus').html('')
  loadData();

});

function unitCatalog(id) {
  $('#sector').html('')
  $('#sectorplus').html('')
  let url="/catalog/load_unit.php"
  let formData= new FormData()
  formData.append('unit_id', id)
  fetch(url, {method: 'POST', body: formData})
  .then(function(response){
    return response.text()
  })
  .then(function(data){
    $('#content').html(data);
  })
}

function loadData(){
  $('#butt').html("")
  $('#sector').html('')
  $('#sectorplus').html('')
  let url="/catalog/list_unit.php"
  fetch(url)
  .then(function(response){
    return response.text()
  })
  .then(function(data){
    $('#content').html(data);
  })
}

//   $(document).on('keyup', '#searchString', function(){
//   var searchString = $('#searchString').val();
//   if(searchString.length>=3){
//   $.ajax({
//     url:"/catalog/catalog_search.php",
//     method:"POST",
//     data:{searchString:searchString},
//     dataType:"text",
//     success:function(data){
//      $('#content').html(data);

//    }
//  });}
// else{loadData();}
// });

function countDownloads() {
  myVar = setTimeout(showLoader, 10);
  $.ajax({
    url: "countdownloads.php",
    cache: false,
    dataType:"html",
    success: function(data){
    }
  });

}
function showLoader() {
  document.getElementById("loader").style.display = "block";
  var timerId = setTimeout(function tick() {
    if (getCookie("catalogDownload")!="false"){
      document.getElementById("loader").style.display = "none";
// sessionStorage.setItem("catalogDownload", "false");
document.cookie = "catalogDownload=false";
console.log("Загрузка завершена");
}
else {

}
timerId = setTimeout(tick, 3000);
}, 3000);
}
// возвращает cookie с именем name, если есть, если нет, то undefined
function getCookie(name) {
  var matches = document.cookie.match(new RegExp(
    "(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
    ));
  return matches ? decodeURIComponent(matches[1]) : undefined;
}




///////////////STRUCTURE//////////////////////////////////G6
function unitGetUnit(id) {
  $('#sector').html('')
  $('#sectorplus').html('')
  console.log(id);
  let url="/catalog/load_unit.php"
  let formData= new FormData
  formData.append('parentId', id)
  fetch(url, {method: 'POST', body: formData})
  .then(function(response){
    return response.text()
  })
  .then(function(data){
    data=( $.parseJSON(data))
    $('#content').html(data[0]);
    $('#sector').append(data[1])
    // $('#butt').html("<button type='button' class='btn btn-primary' onclick='getStructure("+id+")'>Структура подразделения</button>")
    getUnitName(id)
    getStructure(id)
  })
}
function unitGetChildren(prId, chId){
  console.log('prId:',prId)
  console.log('chId:',chId)
  $('#sector').html('<a href="#" onclick="loadData()">Справочник телефонов</a>')
  $('#sectorplus').html('')
  var sector=document.getElementById('sector')
  let url="/catalog/load_children.php"
  let formData= new FormData
  formData.append('childrenId', chId)
  formData.append('parentId',prId)
  console.log('formData', formData)
  fetch(url, {method: 'POST', body: formData})
  .then(function(response){
    return response.text()
  })
  .then(function(data){
    data=( $.parseJSON(data))
    $('#content').html(data[0]);
    $('#sector').html(data[1])
    // $('#butt').html("<button type='button' class='btn btn-primary' onclick='modalShow()'>Структура подразделения</button>")
    getUnitName(prId)
  })
  ;
}
function modalShow(){$('#myModalCRUD').modal('show');}
////////////////////////////Поиск номера телефона///////////////////в структуре//////////
function searchNumber(){
    // $('#exampleModalLong').modal('show');
    var phoneNumber=document.getElementById('searchNumber').value;
    let url="../catalog/search_number.php"
    let formData= new FormData()
    formData.append('phoneNumber', phoneNumber)
    fetch(url, {method: 'POST', body: formData})
    .then(function(response){
      return response.text()
    })
    .then(function(data){
      console.log('Массив предков', data)
                if (data!='null'){
            data=( $.parseJSON(data))
            chId=data[0]
            prId=data[data.length-1]
          // console.log(data[data.length-1])

          unitGetChildren(prId, chId)
          setTimeout(FindOnPage, 2000, 'searchNumber', prId);
        } else {
         alert('Номер не найден');
       }
    })
  }

/////////
///Подсветка номера после поиска////////
// var lastResFind=""; // последний удачный результат
// var copy_page=""; // копия страницы в ихсодном виде
function TrimStr(s) {
 s = s.replace( /^\s+/g, '');
 return s.replace( /\s+$/g, '');
}
function FindOnPage(inputId, prId) {//ищет текст на странице, в параметр передается ID поля для ввода
  console.log(prId)
  let content=document.getElementById('content')
  var lastResFind=""; // последний удачный результат
var copy_page=""; // копия страницы в ихсодном виде
var obj = window.document.getElementById(inputId);
var textToFind;

if (obj) {
    textToFind = TrimStr(obj.value);//обрезаем пробелы
  } else {
    alert("Введенная фраза не найдена");
    return;
  }
  if (textToFind == "") {
    alert("Вы ничего не ввели");
    return;
  }

  if(content.innerHTML.indexOf(textToFind)=="-1")
    alert("Ничего не найдено, проверьте правильность ввода!");

  if(copy_page.length>0)
    content.innerHTML=copy_page;
  else copy_page=content.innerHTML;


  // documen/t.body.innerHTML = document.body.innerHTML.replace(eval("/name="+lastResFind+"/gi")," ");//стираем предыдущие якори для скрола
  content.innerHTML = content.innerHTML.replace(eval("/"+textToFind+"/gi"),"<a name="+textToFind+" style='background:red'>"+textToFind+"</a>"); //Заменяем найденный текст ссылками с якорем;
  // lastResFind=textToFind; // сохраняем фразу для поиска, чтобы в дальнейшем по ней стереть все ссылки
  window.location = '#'+textToFind;//перемещаем скрол к последнему найденному совпадению
  // $('#butt').html("<button type='button' class='btn btn-primary' onclick='getStructure("+prId+")'>Структура подразделения</button>")
  getUnitName(prId)
}
/////////
function getUnitName(id) {
  fetchData(id)
  let url="/structure/get_name_unit.php"
  let formData = new FormData()
  formData.append('id', id)
  fetch(url, {method:'POST', body: formData})
  .then(function(response){
    return response.text()
  })
  .then(function(name){
    console.log('body', name)
    $('#butt').html("<button type='button' class='btn btn-primary' onclick='getStructure("+id+")'>Структура "+name+"</button>")
    
  })
}
function getStructure(id) {
  fetchData(id)
  let url="/structure/get_name_unit.php"
  let formData = new FormData()
  formData.append('id', id)
  fetch(url, {method:'POST', body: formData})
  .then(function(response){
    return response.text()
  })
  .then(function(body){
    console.log('body', body)
    $('#myModalCRUDTitle').html(body);
  })
  .then(function(){
    modalShow()
  })
}

function fetchData(id){
  if(id==null){
    console.log('fetchData: is null')
  }
  else{
    console.log('Загружаю файл: '+id+'.json')
  }

    // var result="";
    let url="converter.php"
    let formData= new FormData()
    formData.append('parentId', id)
    // var parentId=id
    console.log('parentId:', id)
    fetch(url, {method: 'POST', body: formData})
    .then(function(){
      fetch('../data/'+id+'.json')
      .then((res) => res.json())
      .then((data) => {
        graph.data(data);
        graph.render();

      });
    })
  };
  //Ищем ID родителя
  function getParentId(childrenId){
    let url="/structure/search_ferst_parent.php"
    let formData = new FormData()
    formData.append('childrenId', childrenId)
    fetch(url, {method:'POST', body: formData})
    .then(function(response){
      return response.text()
    })
    .then(function(data){
      chId=data[0]
      prId=data[data.length-1]
      var id = JSON.parse(data)
      var parentId=id[id.length-1]
      console.log('parentId:'+parentId)
      unitGetChildren(parentId, childrenId)
      $('#myModalCRUD').modal('hide');
    })
  }