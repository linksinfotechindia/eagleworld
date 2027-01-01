    <footer class="sticky-footer">
      <div class="container">
	 <?php $sql = "SELECT * FROM ".$tblName." ".$wherecond." order by id desc LIMIT ".$pageLimit." , ".$setLimit;
					//echo $sql;
					$result = mysqli_query($conn,$sql);
					$row = mysqli_fetch_array($result);?>
        <div class="text-center">
          <small>Copyright Indoor Gardener India</small>
        </div>
      </div>
    </footer>