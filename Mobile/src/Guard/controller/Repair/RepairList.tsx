import React, { useState, useEffect, useMemo } from "react";
import {
  Box,
  Typography,
  Paper,
  List,
  ListItem,
  IconButton,
  Menu,
  MenuItem,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  Button,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import profileImage from "../../../assets/icon/profile.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import * as Icons from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import Chart from "react-apexcharts";

import "@/css/index.css";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";

const RepairRequestList = () => {
  const navigate = useNavigate();
  const [isRefreshing, setIsRefreshing] = useState(false);
  
  // Filter
  const [filterAnchorEl, setFilterAnchorEl] = useState(null);
  const [statusFilter, setStatusFilter] = useState("all");
  
  // แก้ไข
  const [editDialogOpen, setEditDialogOpen] = useState(false);
  const [selectedItem, setSelectedItem] = useState(null);
  
  // เรียงลำดับ
  const [sortAnchorEl, setSortAnchorEl] = useState(null);
  const [sortOrder, setSortOrder] = useState("newest");

  const repairRequestDataOriginal = useMemo(() => [
    {
      id: "WR2405-00004",
      date: "5/20/2024",
      time: "09:40 AM",
      itemName: "เครื่องจักร 2",
      project: "Staff NET CUBE",
      issueType: "เครื่องเสียงดัง",
      status: "Submitted",
      nextStatus: "วรรณนา",
    },
    {
      id: "WR2405-00005",
      date: "5/20/2024",
      time: "09:41 AM",
      itemName: "ลำโพง Marshall",
      project: "Staff NET CUBE",
      issueType: "เสียงแตก ดังอีดๆ",
      status: "Submitted",
      nextStatus: "พงษ์",
    },
    {
      id: "WR2405-00006",
      date: "5/20/2024",
      time: "09:42 AM",
      itemName: "ทีวี LG",
      project: "Staff NET CUBE",
      issueType: "จอมืด",
      status: "Open",
      nextStatus: "Opened",
    },
    {
      id: "WR2405-00007",
      date: "5/20/2024",
      time: "09:42 AM",
      itemName: "โซฟา",
      project: "Staff NET CUBE",
      issueType: "ขาด",
      status: "Closed",
      nextStatus: "Closed",
    },
  ], []);
  
  const [repairRequestData, setRepairRequestData] = useState([]);
  
  const handleFilterClick = (event) => {
    setFilterAnchorEl(event.currentTarget);
  };
  
  const handleFilterClose = () => {
    setFilterAnchorEl(null);
  };
  
  const handleFilterChange = (filter) => {
    setStatusFilter(filter);
    handleFilterClose();
  };
  
  const handleEditClick = () => {
    setEditDialogOpen(true);
  };
  
  const handleSortClick = (event) => {
    setSortAnchorEl(event.currentTarget);
  };
  
  const handleSortClose = () => {
    setSortAnchorEl(null);
  };
  
  const handleSortChange = (order) => {
    setSortOrder(order);
    handleSortClose();
  };
  
  const handleRefresh = () => {
    setIsRefreshing(true);
    
    // จำลองการโหลดข้อมูลใหม่ 
    // ในการใช้งานจริงควรดึงข้อมูลจาก API
    setTimeout(() => {
      setIsRefreshing(false);
    }, 1000);
  };
  
  useEffect(() => {
    let filteredData = [...repairRequestDataOriginal];
    if (statusFilter !== "all") {
      filteredData = repairRequestDataOriginal.filter(item => item.status === statusFilter);
    }
    
    const sortedData = [...filteredData];
    if (sortOrder === "newest") {
      // เรียงตามวันที่และเวลาล่าสุด
      sortedData.sort((a, b) => {
        const dateA = new Date(`${a.date} ${a.time}`);
        const dateB = new Date(`${b.date} ${b.time}`);
        return dateB.getTime() - dateA.getTime();
      });
    } else if (sortOrder === "oldest") {
      // เรียงตามวันที่และเวลาเก่าสุด
      sortedData.sort((a, b) => {
        const dateA = new Date(`${a.date} ${a.time}`);
        const dateB = new Date(`${b.date} ${b.time}`);
        return dateA.getTime() - dateB.getTime();
      });
    } else if (sortOrder === "itemName") {
      // เรียงตามชื่อสินทรัพย์
      sortedData.sort((a, b) => a.itemName.localeCompare(b.itemName));
    }
    
    setRepairRequestData(sortedData);
  }, [repairRequestDataOriginal, statusFilter, sortOrder]);
  
  // กราฟข้อมูล
  const [chartData, setChartData] = useState({
    series: [],
    options: {
      chart: {
        type: "donut",
      },
      labels: [],
      colors: ["#81D4FA", "#4FC3F7", "#0288D1"],
      legend: { show: false },
      dataLabels: {
        enabled: true,
        formatter: (val, opts) => {
          const label = opts.w.globals.labels[opts.seriesIndex];
          const count = opts.w.globals.series[opts.seriesIndex];
          return `${label} (${count})`;
        },
        style: {
          fontSize: "12px",
          colors: ["#aaa"],
        },
      },
      plotOptions: {
        pie: {
          donut: {
            size: "70%",
            labels: { show: false },
          },
          dataLabels: {
            offset: -10,
          },
        },
      },
    },
  });

  useEffect(() => {
    // นับจำนวนรายการตามสถานะ
    const statusCount = {};
    repairRequestData.forEach(item => {
      const status = item.status;
      statusCount[status] = (statusCount[status] || 0) + 1;
    });

    // แปลงเป็นรูปแบบที่ใช้กับกราฟ
    const labels = Object.keys(statusCount);
    const series = labels.map(label => statusCount[label]);

    setChartData(prev => ({
      ...prev,
      series,
      options: {
        ...prev.options,
        labels,
      }
    }));
  }, [repairRequestData]);

  const handleBackStep = () => navigate(-1);
  const handleSettingClick = () => navigate(GUARD_PROFILE_PATH);
  const handleItemClick = (id) => navigate(`/driver/repair/${id}`);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBackButton={true}
      onBackClick={handleBackStep}
      showSubmitButton={false}
      showBackgroundCircles={true}
      onSettingClick={handleSettingClick}
      containerSx={{ backgroundColor: "#f9f9f9" }}
      contentSx={{
        pt: 4,
        justifyContent: "flex-start",
        alignItems: "flex-start",
        overflowY: "auto",
      }}
    >
      <ProfileComponent
        profileImage={profileImage}
        userName="สมชาย ใจดี"
        showName={true}
        greeting="สวัสดี"
        containerSx={{ mt: 2, ml: 10, mb: 2 }}
      />

      <Paper elevation={1} sx={{ width: "100%", borderRadius: 3, p: 3, my: 1 }}>
        <Typography
          sx={{
            fontWeight: "medium",
            mb: 3,
            textAlign: "center",
            color: "#263238",
          }}
        >
          รายการแจ้งซ่อม
        </Typography>

        {/* กราฟ donut + legend ขวา */}
        <Box
          sx={{
            display: "flex",
            justifyContent: "center",
            alignItems: "top",
          }}
        >
          <Chart
            options={chartData.options}
            series={chartData.series}
            type="donut"
            height={180}
            width={200}
          />
          <Box sx={{ ml: 3 }}>
            {chartData.options.labels.map((label, index) => (
              <Box
                key={index}
                sx={{ display: "flex", alignItems: "center", mb: 1 }}
              >
                <Box
                  sx={{
                    width: 10,
                    height: 10,
                    borderRadius: "50%",
                    backgroundColor: chartData.options.colors[index % chartData.options.colors.length],
                    mr: 1,
                  }}
                />
                <Typography sx={{ fontSize: 14 }}>
                  {label} ({chartData.series[index]})
                </Typography>
              </Box>
            ))}
          </Box>
        </Box>

        {/* Toolbar icons */}
        <Box
          sx={{
            display: "flex",
            justifyContent: "space-between",
            background: "linear-gradient(to right, #00bfa5, #00e5ff)",
            color: "white",
            borderRadius: 2,
            px: 2,
            py: 1.5,
            mb: 2,
          }}
        >
          <Box sx={{ display: "flex", gap: 2 }}>
            {/* Filter icon */}
            <IconButton sx={{ color: "white", p: 0 }} onClick={handleFilterClick}>
              <Icons.FilterAlt />
            </IconButton>
            <Menu
              anchorEl={filterAnchorEl}
              open={Boolean(filterAnchorEl)}
              onClose={handleFilterClose}
            >
              <MenuItem onClick={() => handleFilterChange("all")}>ทั้งหมด</MenuItem>
              <MenuItem onClick={() => handleFilterChange("Open")}>Open</MenuItem>
              <MenuItem onClick={() => handleFilterChange("Submitted")}>Submitted</MenuItem>
              <MenuItem onClick={() => handleFilterChange("Closed")}>Closed</MenuItem>
            </Menu>
            
            {/* Edit icon */}
            <IconButton sx={{ color: "white", p: 0 }} onClick={handleEditClick}>
              <Icons.Edit />
            </IconButton>
          </Box>
          <Box sx={{ display: "flex", gap: 2 }}>
            {/* Sort icon */}
            <IconButton sx={{ color: "white", p: 0 }} onClick={handleSortClick}>
              <Icons.SwapVert />
            </IconButton>
            <Menu
              anchorEl={sortAnchorEl}
              open={Boolean(sortAnchorEl)}
              onClose={handleSortClose}
            >
              <MenuItem onClick={() => handleSortChange("newest")}>ล่าสุด</MenuItem>
              <MenuItem onClick={() => handleSortChange("oldest")}>เก่าสุด</MenuItem>
              <MenuItem onClick={() => handleSortChange("itemName")}>ตามชื่อสินทรัพย์</MenuItem>
            </Menu>
            
            <IconButton sx={{ color: "white", p: 0 }} onClick={handleRefresh}>
              <Icons.Refresh />
            </IconButton>
          </Box>
        </Box>

        {/* รายการแจ้งซ่อม */}
        <List disablePadding>
          {isRefreshing ? (
            <Box sx={{ textAlign: 'center', p: 3 }}>
                <Icons.Cached sx={{ fontSize: 40, color: '#00BFA5', animation: "spin 1s linear infinite" }} />
              <Typography sx={{ mt: 1 }}>กำลังโหลดข้อมูล...</Typography>
            </Box>
          ) : repairRequestData.length === 0 ? (
            <Box sx={{ textAlign: 'center', p: 3 }}>
              <Typography>ไม่พบรายการที่ตรงกับเงื่อนไข</Typography>
            </Box>
          ) : (
            repairRequestData.map((item, index) => (
              <React.Fragment key={item.id}>
                <ListItem
                  sx={{
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "flex-start",
                    width: "100%",
                    px: 1,
                    py: 2,
                    position: "relative",
                    borderBottom:
                      index !== repairRequestData.length - 1
                        ? "1px solid #e0e0e0"
                        : "none",
                    cursor: "pointer",
                  }}
                  onClick={() => handleItemClick(item.id)}
                >
                  {/* แบ่งซ้ายขวา */}
                  <Box sx={{ width: "100%" }}>
                    {/* ชื่อสินทรัพย์ | สถานะ */}
                    <Box sx={{ display: "flex", justifyContent: "space-between", mb: 1 }}>
                      <Typography sx={{ fontWeight: "medium", fontSize: 14 }}>
                        ชื่อสินทรัพย์ : {item.itemName}
                      </Typography>
                      <Typography sx={{ fontSize: 13 }}>
                        สถานะเอกสาร : {item.status}
                      </Typography>
                    </Box>
                    
                    {/* บรรทัดที่ 2: เว้นว่าง */}
                    <Box sx={{ height: 4 }} />
                    
                    {/* บรรทัดที่ 3-6 */}
                    <Box sx={{ display: "flex", justifyContent: "space-between" }}>
                      {/* ฝั่งซ้าย */}
                      <Box sx={{ flex: 1 }}>
                        <Typography sx={{ fontSize: 13, color: "#555", mb: 0.5 }}>
                          Issue No. : {item.id}
                        </Typography>
                        
                        <Typography sx={{ fontSize: 13, color: "#555", mb: 0.5 }}>
                          วัน-เวลาที่แจ้ง : {item.date} {item.time}
                        </Typography>
                        
                        <Typography sx={{ fontSize: 13, color: "#555", mb: 0.5 }}>
                          ชื่อผู้แจ้ง : {item.project}
                        </Typography>
                        
                        <Typography sx={{ fontSize: 13, color: "#555" }}>
                          รายละเอียดปัญหา : {item.issueType}
                        </Typography>
                      </Box>
                      
                      {/* ฝั่งขวา */}
                      <Box sx={{ display: "flex", flexDirection: "column", alignItems: "flex-end", ml: 2 }}>
                        <IconButton
                          size="small"
                          sx={{
                            bgcolor: "#FFFFFF",
                            color: "#00BFA5",
                            width: 40,
                            height: 40,
                            border: "2px solid #00BFA5",
                            borderRadius: "50%",
                            "&:hover": { 
                              bgcolor: "#F5F5F5",
                              color: "#00897B"
                            },
                          }}
                        >
                          <Icons.ChevronRight sx={{ fontSize: 40 }} />
                        </IconButton>
                        
                        <Typography sx={{ fontSize: 13, color: "#555", alignSelf: "flex-end", mt: 1 }}>
                          รับงานโดย : {item.nextStatus}
                        </Typography>
                      </Box>
                    </Box>
                  </Box>
                </ListItem>
              </React.Fragment>
            ))
          )}
        </List>
      </Paper>
    </AppLayout>
  );
};

export default RepairRequestList;