import{api,state,notify}from'./api';
export async function startTour(){
 if(location.pathname!=='/app/tour'){location.assign('/app/tour');return;}
 const{driver}=await import('driver.js');await import('driver.js/dist/driver.css');
 const onToday=!!document.querySelector('#today-cta');
 const steps=onToday?[
 {element:'#today-cta',popover:{title:'Bắt đầu từ đây',description:'Ứng dụng ưu tiên ôn đến hạn, rồi mới đến bài mới. Tiến độ được lưu sau mỗi câu.'}},
 {element:'#due-count',popover:{title:'Ôn đến hạn',description:'Mỗi thẻ là một nghĩa và một kỹ năng. Mỗi phiên ôn tối đa 20 thẻ.'}},
 {element:'.quick-actions',popover:{title:'Thử nghe và nói',description:'Nghe mẫu hoặc ghi âm khi bạn sẵn sàng. Từ chối micro vẫn học được.'}}
 ]:[{popover:{title:'Một vòng học rõ ràng',description:'Đọc nghĩa → nghe mẫu → thử trả lời → xem giải thích. Vào Hôm nay để xem hướng dẫn neo theo từng nút.'}}];
 const d=driver({showProgress:true,animate:!matchMedia('(prefers-reduced-motion: reduce)').matches,nextBtnText:'Tiếp',prevBtnText:'Quay lại',doneBtnText:'Hoàn tất',progressText:'{{current}} / {{total}}',allowClose:true,steps,onDestroyed:()=>{api('/tour','POST',{}).then(()=>state.user.tour_version=1).catch(e=>notify(e.message));}});d.drive();
}
