$(document).ready(function(){ 	
//alert("Hi");
  
	 

});
var ihostname = window.location.hostname;
if(ihostname == 'localhost'){
	var accesspath = "http://localhost/projects/waymore/admin/handlerequest.php";
}else{
	var accesspath = "http://linksinfotech.in.net/waymore/admin/handlerequest.php";	
}
//var accesspath = "http://localhost/projects/hotelbooking/admin/handlerequest.php";
 //var accesspath = "http://linksinfotech.in.net/hotelbooking/admin/handlerequest.php";	

function updateroom(roomid,idate,value,maxroom){
	if(value > maxroom){
		alert("Rooms not available"); return false;
	}
	 var data = '&requestAction=updateroom&roomid='+roomid+'&idate='+idate+'&value='+value+'&maxroom='+maxroom; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {  console.log(data); //alert(data);
		 // $("#showdates").html(data);	
		  
		  
		  
		  }	});
}function updateroomprice(timeslot,roomid,idate,value){
	 var data = '&requestAction=updateroomprice&timeslot='+timeslot+'&roomid='+roomid+'&idate='+idate+'&value='+value; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 { 
			
	  //alert(data);
		 // $("#showdates").html(data);	
		  
		  
		  
		  }	});
}
function savehoteltime(dateid){
	//swal(dateid);
	 var data = '&requestAction=savehoteltime&dateid='+dateid; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {// alert(data);
		  $("#showdates").html(data);	
		  
		  
		  
		  }	});
	
}
function getdateranges(hotelid)
{  //swal("Hi");
	  //swal(mainroomtype);
	var fromdate = document.getElementById('fromdate').value;  //swal(mainroomtype);
	var todate = document.getElementById('todate').value;  //swal(mainroomtype);
	if((fromdate=='')||(todate=='')){
		  swal("Please Select date");
		  $('#fromdate').val("");
		  $('#fromdate').focus();
		  return false;
		 
	  }
	  var data = '&requestAction=getdateranges&fromdate='+fromdate+'&todate='+todate+'&hotelid='+hotelid; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {// alert(data);
		  $("#showdates").html(data);	
		  
		  
		  
		  }	});
	
}function getroomname(id)
{// swal(id);
	var mainroomtype = document.getElementById('mainroomtype').value;  //swal(mainroomtype);
	if((mainroomtype=='')){
		  swal("Please Select roomtype");
		  $('#mainroomtype').val("");
		  $('#mainroomtype').focus();
		  return false;
		 
	  }
	  var data = '&requestAction=getroomname&id='+mainroomtype; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {// alert(data);
		  $("#showhotelnames").html(data);	
		  
		  
		  
		  }	});
	
}function getlocation(id)
{// swal(id);
	var cityid = document.getElementById('cityid').value;  //swal(mainroomtype);
	if((cityid=='')){
		  swal("Please Select City");
		  $('#cityid').val("");
		  $('#cityid').focus();
		  return false;
		 
	  }
	  var data = '&requestAction=getlocation&id='+cityid; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {// alert(data);
		  $("#showlocation").html(data);	
		  
		  
		  
		  }	});
	
}

function addamminitytohotel(ammid,hotelid,value)
{  //swal(ammid);
	
	  var data = '&requestAction=updatehotelaminity&ammid='+ammid+'&hotelid='+hotelid+'&value='+value; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {  //alert(data);
		  //$("#showhotelnames").html(data);	
		  
		  
		  
		  }	});
	
}