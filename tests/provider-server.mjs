import http from 'node:http';
http.createServer(async (req,res)=>{
 let raw='';for await(const part of req)raw+=part;
 res.setHeader('Content-Type','application/json');
 if(req.url.endsWith('/models')){res.end(JSON.stringify({data:[{id:'contract-test-model'}]}));return;}
 const p=JSON.parse(raw||'{}'),mode=p.model;
 if(['401','429','500'].includes(mode)){res.writeHead(Number(mode));res.end('{}');return;}
 if(p.stream){
  res.setHeader('Content-Type','text/event-stream');
  if(mode==='stream-bad'){res.end('data: {broken}\n\n');return;}
  for(const text of ['Xin chào. ','Đây là stream kiểm thử.'])res.write('data: '+JSON.stringify({choices:[{delta:{content:text}}]})+'\n\n');
  if(mode!=='stream-cut')res.write('data: [DONE]\n\n');res.end();return;
 }
 if(mode==='bad-json'){res.end('{broken');return;}
 if(mode==='empty'){res.end(JSON.stringify({choices:[]}));return;}
 if(mode==='timeout'){setTimeout(()=>res.end('{}'),7000);return;}
 const content=mode==='classification'?JSON.stringify({cefr_level:null,confidence:.2,reason:'Chưa đủ căn cứ.'}):mode==='generation'?JSON.stringify({kind:'typing',prompt:'Điền lời chào',sentence:'____, my name is Lan.',accepted_answers:['hello'],explanation:'Hello là lời chào.'}):'Đây là phản hồi từ fake provider dành riêng cho kiểm thử contract.';
 res.end(JSON.stringify({choices:[{message:{content}}],usage:{prompt_tokens:24,completion_tokens:18}}));
}).listen(20129,'127.0.0.1',()=>console.log('Contract-only provider listening on loopback 20129'));
