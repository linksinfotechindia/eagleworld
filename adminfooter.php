<footer class="sticky-footer">
      <div class="container">
        <div class="text-center">
		 <?$loginid = isset($_SESSION['adminlogin_id'])?$_SESSION['adminlogin_id']:"";?>
          <small><?php echo getadminfooter($conn,$loginid);?></small>
        </div>
      </div>
    </footer>